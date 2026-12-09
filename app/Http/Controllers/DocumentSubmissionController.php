<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentSubmissionRequest;
use App\Http\Requests\SubmissionIndexRequest;
use App\Http\Requests\UpdateDocumentSubmissionRequest;
use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Models\IsoDocumentReference;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentSubmissionController extends Controller
{
    public function index(SubmissionIndexRequest $request): View
    {
        $query = DocumentSubmission::query()
            ->with(['faculty', 'requirement', 'isoDocumentReference'])
            ->latest('last_submitted_at');
        $pendingRequirements = collect();
        $isTrash = $request->user()->role === User::ROLE_FACULTY && $request->boolean('trash');

        if ($request->user()->role === User::ROLE_FACULTY) {
            $query->whereBelongsTo($request->user(), 'faculty');
            if ($isTrash) {
                $query->onlyTrashed();
            }

            $pendingRequirements = DocumentRequirement::query()
                ->with('targetFaculty:id')
                ->withCount([
                    'documentSubmissions as faculty_submissions_count' => fn ($query) => $query->where('user_id', $request->user()->id),
                ])
                ->orderBy('due_date')
                ->get()
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToFaculty($request->user()))
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->faculty_submissions_count === 0)
                ->values();
        }

        if ($request->user()->role === User::ROLE_ASSISTANT_QUAMES) {
            $query->whereHas('faculty', fn ($query) => $query->where('program', $request->user()->program));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->validated('status'));
        }

        return view('submissions.index', [
            'submissions' => $query->paginate(15)->withQueryString(),
            'statuses' => $request->user()->role === User::ROLE_HEAD_QUAMES
                ? [
                    DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
                    DocumentSubmission::STATUS_RECOMMENDED,
                    DocumentSubmission::STATUS_APPROVED,
                    DocumentSubmission::STATUS_REJECTED,
                ]
                : DocumentSubmission::STATUSES,
            'selectedStatus' => $request->validated('status'),
            'canCreate' => $request->user()->can('create', DocumentSubmission::class),
            'pendingRequirements' => $pendingRequirements,
            'isTrash' => $isTrash,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('submissions.form', [
            'submission' => new DocumentSubmission,
            'requirements' => DocumentRequirement::availableToFaculty($user),
            'isoReferences' => IsoDocumentReference::query()
                ->where('is_active', true)
                ->orderBy('document_code')
                ->get(),
            'selectedRequirementId' => $request->integer('document_requirement_id'),
        ]);
    }

    public function store(StoreDocumentSubmissionRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw new RuntimeException('A PDF upload is required to create a submission.');
        }

        $isoReference = IsoDocumentReference::query()
            ->where('is_active', true)
            ->findOrFail($attributes['iso_document_reference_id']);
        $now = now();
        $filePath = null;

        try {
            $filePath = $this->storeUploadedFile($file);

            $submission = DocumentSubmission::create([
                'user_id' => $request->user()->id,
                'document_requirement_id' => $attributes['document_requirement_id'],
                'iso_document_reference_id' => $isoReference->id,
                'selected_iso_revision' => $attributes['selected_iso_revision'],
                'iso_validation_status' => $this->isoValidationStatus(
                    $attributes['selected_iso_revision'],
                    $isoReference->latest_revision,
                ),
                'file_path' => $filePath,
                'original_filename' => $this->originalFilename($file),
                'status' => DocumentSubmission::STATUS_SUBMITTED,
                'initial_submitted_at' => $now,
                'last_submitted_at' => $now,
                'correction_count' => 0,
            ]);
        } catch (RuntimeException $exception) {
            if ($filePath !== null) {
                Storage::disk('local')->delete($filePath);
            }

            return redirect()
                ->back()
                ->withInput($request->except('file'))
                ->withErrors(['file' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            if ($filePath !== null) {
                Storage::disk('local')->delete($filePath);
            }

            throw $exception;
        }

        Notification::send(
            User::query()
                ->where(function ($query) use ($request): void {
                    $query->where('role', User::ROLE_HEAD_QUAMES)
                        ->orWhere(function ($query) use ($request): void {
                            $query->where('role', User::ROLE_ASSISTANT_QUAMES)
                                ->where('program', $request->user()->program);
                        });
                })
                ->get(),
            new AppNoticeNotification(
                'New faculty submission',
                $request->user()->name.' submitted '.$submission->requirement->title.'.',
                route('submissions.show', $submission, false),
                'submission',
                $submission->id,
            ),
        );

        return redirect()
            ->route('submissions.show', $submission)
            ->with('status', 'Document submitted successfully.');
    }

    public function show(DocumentSubmission $documentSubmission): View
    {
        Gate::authorize('view', $documentSubmission);

        $documentSubmission->load([
            'faculty',
            'requirement',
            'isoDocumentReference',
            'assistantReviewer',
            'headReviewer',
            'histories.actor',
        ]);
        $user = auth()->user();
        $latestReviewHistory = $documentSubmission->histories->first(
            fn (DocumentSubmissionHistory $history): bool => in_array($history->action, [
                DocumentSubmissionHistory::ACTION_RETURNED_FOR_CORRECTION,
                DocumentSubmissionHistory::ACTION_ASSISTANT_REVIEW,
            ], true)
                && $history->file_path === $documentSubmission->file_path
                && $history->annotations !== null,
        );

        return view('submissions.show', [
            'submission' => $documentSubmission,
            'reviewAnnotations' => $latestReviewHistory?->annotations ?? [],
            'canEdit' => $user->can('update', $documentSubmission),
            'canDelete' => $user->can('delete', $documentSubmission),
            'canAssistantReview' => $user->can('assistantReview', $documentSubmission),
            'canHeadReview' => $user->can('headReview', $documentSubmission),
        ]);
    }

    public function edit(DocumentSubmission $documentSubmission): View
    {
        Gate::authorize('update', $documentSubmission);

        $user = auth()->user();

        return view('submissions.form', [
            'submission' => $documentSubmission,
            'requirements' => DocumentRequirement::withTrashed()
                ->with('targetFaculty:id,name')
                ->orderBy('due_date')
                ->get()
                ->filter(
                    fn (DocumentRequirement $requirement): bool => $requirement->id === $documentSubmission->document_requirement_id
                        || (! $requirement->trashed() && $requirement->isAssignedToFaculty($user)),
                )
                ->values(),
            'isoReferences' => IsoDocumentReference::withTrashed()
                ->where(function ($query) use ($documentSubmission): void {
                    $query->where(function ($query): void {
                        $query->whereNull('deleted_at')
                            ->where('is_active', true);
                    })->orWhereKey($documentSubmission->iso_document_reference_id);
                })
                ->orderBy('document_code')
                ->get(),
            'selectedRequirementId' => $documentSubmission->document_requirement_id,
        ]);
    }

    public function update(
        UpdateDocumentSubmissionRequest $request,
        DocumentSubmission $documentSubmission,
    ): RedirectResponse {
        $attributes = $request->validated();
        $newFilePath = null;

        try {
            $documentSubmission = DB::transaction(function () use (
                $request,
                $documentSubmission,
                $attributes,
                &$newFilePath,
            ): DocumentSubmission {
                $submission = DocumentSubmission::query()
                    ->lockForUpdate()
                    ->findOrFail($documentSubmission->id);

                Gate::authorize('update', $submission);
                $oldFilePath = $submission->file_path;
                $oldOriginalFilename = $submission->original_filename;

                if ($request->hasFile('file')) {
                    $file = $request->file('file');

                    if (! $file instanceof UploadedFile) {
                        throw new RuntimeException('The uploaded PDF could not be read.');
                    }

                    $newFilePath = $this->storeUploadedFile($file);
                    $attributes['file_path'] = $newFilePath;
                    $attributes['original_filename'] = $this->originalFilename($file);
                }

                $isoReference = IsoDocumentReference::withTrashed()->findOrFail($attributes['iso_document_reference_id']);
                abort_unless(
                    ($isoReference->is_active && ! $isoReference->trashed())
                        || $isoReference->id === $submission->iso_document_reference_id,
                    404,
                );

                $attributes['iso_validation_status'] = $this->isoValidationStatus(
                    $attributes['selected_iso_revision'],
                    $isoReference->latest_revision,
                );
                $attributes['last_submitted_at'] = now();

                if ($submission->status === DocumentSubmission::STATUS_NEEDS_CORRECTION) {
                    $correctionRemarks = $submission->head_remarks ?? $submission->assistant_remarks;
                    $attributes['status'] = DocumentSubmission::STATUS_UNDER_REVIEW;
                    $attributes['correction_count'] = $submission->correction_count + 1;
                    $attributes['assistant_remarks'] = null;
                    $attributes['assistant_reviewed_by'] = null;
                } else {
                    $correctionRemarks = null;
                }

                $submission->update($attributes);

                if ($submission->wasChanged('status') && $submission->status === DocumentSubmission::STATUS_UNDER_REVIEW) {
                    $submission->histories()->create([
                        'action' => DocumentSubmissionHistory::ACTION_RESUBMITTED,
                        'status' => DocumentSubmission::STATUS_UNDER_REVIEW,
                        'remarks' => $correctionRemarks,
                        'actor_id' => $request->user()->id,
                        'original_filename' => $oldOriginalFilename,
                        'file_path' => $oldFilePath,
                        'correction_count' => $submission->correction_count,
                    ]);
                }

                return $submission;
            });
        } catch (Throwable $exception) {
            if ($newFilePath !== null) {
                Storage::disk('local')->delete($newFilePath);
            }

            if ($exception instanceof RuntimeException) {
                return redirect()
                    ->back()
                    ->withInput($request->except('file'))
                    ->withErrors(['file' => $exception->getMessage()]);
            }

            throw $exception;
        }

        if (
            $documentSubmission->status === DocumentSubmission::STATUS_UNDER_REVIEW
            && $documentSubmission->correction_count > 0
        ) {
            Notification::send(
                User::query()
                    ->where('role', User::ROLE_ASSISTANT_QUAMES)
                    ->where('program', $documentSubmission->faculty->program)
                    ->get(),
                new AppNoticeNotification(
                    'Faculty resubmission received',
                    $documentSubmission->faculty->name.' resubmitted '.$documentSubmission->requirement->title.'.',
                    route('submissions.show', $documentSubmission, false),
                    'submission',
                    $documentSubmission->id,
                ),
            );
        }

        return redirect()
            ->route('submissions.show', $documentSubmission)
            ->with('status', 'Submission resubmitted successfully.');
    }

    public function destroy(DocumentSubmission $documentSubmission): RedirectResponse
    {
        DB::transaction(function () use ($documentSubmission): void {
            $submission = DocumentSubmission::query()
                ->lockForUpdate()
                ->findOrFail($documentSubmission->id);

            Gate::authorize('delete', $submission);
            $submission->delete();
        });

        return redirect()
            ->route('submissions.index')
            ->with('status', 'Submission moved to trash.');
    }

    public function restore(string $submissionId): RedirectResponse
    {
        $submission = DocumentSubmission::onlyTrashed()->findOrFail((int) $submissionId);
        Gate::authorize('restore', $submission);
        $submission->restore();

        return redirect()
            ->route('submissions.index', ['trash' => 1])
            ->with('status', 'Submission restored.');
    }

    public function download(DocumentSubmission $documentSubmission): StreamedResponse
    {
        Gate::authorize('view', $documentSubmission);
        abort_unless(Storage::disk('local')->exists($documentSubmission->file_path), 404);

        return Storage::disk('local')->download(
            $documentSubmission->file_path,
            $documentSubmission->original_filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function preview(DocumentSubmission $documentSubmission): BinaryFileResponse
    {
        Gate::authorize('view', $documentSubmission);
        abort_unless(Storage::disk('local')->exists($documentSubmission->file_path), 404);

        return response()->file(
            Storage::disk('local')->path($documentSubmission->file_path),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function downloadHistory(
        DocumentSubmission $documentSubmission,
        string $historyId,
    ): StreamedResponse {
        Gate::authorize('view', $documentSubmission);

        $history = $documentSubmission->histories()
            ->whereKey($historyId)
            ->firstOrFail();
        abort_unless(
            $history->file_path !== null
                && Storage::disk('local')->exists($history->file_path),
            404,
        );

        return Storage::disk('local')->download(
            $history->file_path,
            $history->original_filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function storeUploadedFile(UploadedFile $file): string
    {
        try {
            $disk = Storage::disk('local');
            $disk->makeDirectory('document-submissions');
            $filePath = $file->store('document-submissions', 'local');
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'The PDF could not be stored. Check storage permissions and try again.',
                0,
                $exception,
            );
        }

        if (! is_string($filePath)) {
            throw new RuntimeException('The PDF could not be stored.');
        }

        return $filePath;
    }

    private function originalFilename(UploadedFile $file): string
    {
        return Str::of($file->getClientOriginalName())
            ->replace('\\', '/')
            ->afterLast('/')
            ->toString();
    }

    private function isoValidationStatus(string $selectedRevision, string $latestRevision): string
    {
        return $selectedRevision === $latestRevision
            ? DocumentSubmission::ISO_VALIDATED
            : DocumentSubmission::ISO_REVISION_MISMATCH;
    }
}
