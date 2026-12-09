<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequirementRequest;
use App\Http\Requests\UpdateDocumentRequirementRequest;
use App\Models\ActivityLog;
use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentRequirementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isTrash = $user->role === User::ROLE_HEAD_QUAMES && $request->boolean('trash');
        $requirements = DocumentRequirement::query()
            ->with(['deadlineChangeLogs.changedBy', 'creator', 'targetFaculty:id,name'])
            ->orderBy('due_date');

        if ($isTrash) {
            $requirements->onlyTrashed();
        }

        if ($user->role === User::ROLE_FACULTY) {
            $requirements->withCount([
                'documentSubmissions as faculty_submissions_count' => fn ($query) => $query->where('user_id', $user->id),
            ]);
        }

        $assistantFacultyMembers = $user->role === User::ROLE_ASSISTANT_QUAMES && $user->program !== null
            ? User::query()
                ->where('role', User::ROLE_FACULTY)
                ->where('program', $user->program)
                ->get()
            : collect();

        $requirements = $requirements->get();

        if ($user->role === User::ROLE_FACULTY) {
            $requirements = $requirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToFaculty($user))
                ->values();
        } elseif ($user->role === User::ROLE_ASSISTANT_QUAMES) {
            $requirements = $requirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToAnyFaculty($assistantFacultyMembers))
                ->values();
        }

        return view('requirements.index', [
            'requirements' => $requirements,
            'canManageRequirements' => $user->role === User::ROLE_HEAD_QUAMES,
            'isFaculty' => $user->role === User::ROLE_FACULTY,
            'isTrash' => $isTrash,
        ]);
    }

    public function create(): View
    {
        return view('requirements.form', [
            'requirement' => new DocumentRequirement,
            'programs' => User::PROGRAMS,
            'employmentTypes' => User::EMPLOYMENT_TYPES,
            'semesters' => DocumentRequirement::SEMESTERS,
            'facultyMembers' => $this->facultyMembers(),
            'documentTypes' => $this->documentTypes(),
        ]);
    }

    public function store(StoreDocumentRequirementRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $facultyIds = $attributes['faculty_ids'] ?? [];
        unset($attributes['faculty_ids']);

        DB::transaction(function () use ($request, $attributes, $facultyIds): void {
            $requirement = DocumentRequirement::create([
                ...$attributes,
                'created_by' => $request->user()->id,
            ]);
            $requirement->targetFaculty()->sync($facultyIds);
            if ($facultyIds !== []) {
                $this->recordFacultyTargetsChange(
                    $requirement,
                    $request->user()->id,
                    [],
                    collect($facultyIds)->map(fn ($facultyId): int => (int) $facultyId)->sort()->values()->all(),
                );
            }

            $this->notifyFaculty(
                $requirement,
                'New document requirement',
                $requirement->title.' has been added to your requirements.',
            );
        });

        return redirect()
            ->route('requirements.index')
            ->with('status', 'Document requirement created.');
    }

    public function edit(DocumentRequirement $document_requirement): View
    {
        $document_requirement->load('targetFaculty:id,name');

        return view('requirements.form', [
            'requirement' => $document_requirement,
            'programs' => User::PROGRAMS,
            'employmentTypes' => User::EMPLOYMENT_TYPES,
            'semesters' => DocumentRequirement::SEMESTERS,
            'facultyMembers' => $this->facultyMembers(),
            'documentTypes' => $this->documentTypes($document_requirement->document_type),
        ]);
    }

    public function update(
        UpdateDocumentRequirementRequest $request,
        DocumentRequirement $document_requirement,
    ): RedirectResponse {
        $attributes = $request->validated();
        $reason = $attributes['reason'] ?? null;
        $facultyIds = $attributes['faculty_ids'] ?? [];
        unset($attributes['faculty_ids'], $attributes['reason']);

        DB::transaction(function () use ($request, $document_requirement, $attributes, $facultyIds, $reason): void {
            $requirement = DocumentRequirement::query()
                ->lockForUpdate()
                ->findOrFail($document_requirement->id);
            $previousFacultyIds = $requirement->targetFaculty()->pluck('users.id')->map(
                fn ($facultyId): int => (int) $facultyId,
            )->sort()->values()->all();
            $previousDueDate = $requirement->due_date?->toDateString();
            $newDueDate = isset($attributes['due_date'])
                ? Carbon::parse($attributes['due_date'])->toDateString()
                : null;

            if (
                $previousDueDate !== $newDueDate
                && blank($reason)
            ) {
                throw ValidationException::withMessages([
                    'reason' => 'A reason is required when changing the deadline.',
                ]);
            }

            if ($previousDueDate !== $newDueDate) {
                $requirement->deadlineChangeLogs()->create([
                    'previous_due_date' => $previousDueDate,
                    'new_due_date' => $newDueDate,
                    'reason' => $reason,
                    'changed_by' => $request->user()->id,
                ]);
            }

            $requirement->update($attributes);
            $requirement->targetFaculty()->sync($facultyIds);
            $currentFacultyIds = collect($facultyIds)
                ->map(fn ($facultyId): int => (int) $facultyId)
                ->sort()
                ->values()
                ->all();

            if ($previousFacultyIds !== $currentFacultyIds) {
                $this->recordFacultyTargetsChange(
                    $requirement,
                    $request->user()->id,
                    $previousFacultyIds,
                    $currentFacultyIds,
                );
            }

            if ($previousDueDate !== $newDueDate) {
                DocumentSubmission::query()
                    ->with('requirement')
                    ->where('document_requirement_id', $requirement->id)
                    ->where('status', DocumentSubmission::STATUS_APPROVED)
                    ->get()
                    ->each(function (DocumentSubmission $submission) use (
                        $previousDueDate,
                        $newDueDate,
                        $reason,
                        $request,
                    ): void {
                        $previousClassification = $submission->timeliness_classification;
                        $newClassification = $submission->calculateTimelinessClassification();

                        $submission->update([
                            'timeliness_classification' => $newClassification,
                        ]);
                        $submission->histories()->create([
                            'action' => DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED,
                            'status' => DocumentSubmission::STATUS_APPROVED,
                            'remarks' => $reason,
                            'actor_id' => $request->user()->id,
                            'original_filename' => $submission->original_filename,
                            'correction_count' => $submission->correction_count,
                            'previous_timeliness_classification' => $previousClassification,
                            'new_timeliness_classification' => $newClassification,
                            'previous_due_date' => $previousDueDate,
                            'new_due_date' => $newDueDate,
                        ]);
                    });

                $this->notifyFaculty(
                    $requirement,
                    'Requirement deadline updated',
                    $requirement->title.' now has a due date of '.($newDueDate ?? 'no deadline').'.',
                );
            } elseif (
                $requirement->wasChanged([
                    'title',
                    'document_type',
                    'academic_period',
                    'semester',
                    'program',
                    'employment_type',
                    'subjects',
                    'description',
                ]) || $previousFacultyIds !== $currentFacultyIds
            ) {
                $this->notifyFaculty(
                    $requirement,
                    'Requirement updated',
                    $requirement->title.' has been updated. Review its scope and deadline.',
                );
            }
        });

        return redirect()
            ->route('requirements.index')
            ->with('status', 'Document requirement updated.');
    }

    public function destroy(DocumentRequirement $document_requirement): RedirectResponse
    {
        Gate::authorize('delete', $document_requirement);
        $document_requirement->delete();

        return redirect()
            ->route('requirements.index')
            ->with('status', 'Requirement moved to trash.');
    }

    public function restore(string $requirementId): RedirectResponse
    {
        $requirement = DocumentRequirement::onlyTrashed()->findOrFail((int) $requirementId);
        Gate::authorize('restore', $requirement);
        $requirement->restore();

        return redirect()
            ->route('requirements.index', ['trash' => 1])
            ->with('status', 'Requirement restored.');
    }

    /**
     * @return array<int, string>
     */
    private function documentTypes(?string $currentType = null): array
    {
        return collect(DocumentRequirement::STANDARD_DOCUMENT_TYPES)
            ->merge(
                DocumentRequirement::query()
                    ->select('document_type')
                    ->distinct()
                    ->orderBy('document_type')
                    ->pluck('document_type'),
            )
            ->push($currentType)
            ->filter(fn (?string $documentType): bool => filled($documentType))
            ->unique(fn (string $documentType): string => mb_strtolower(trim($documentType)))
            ->values()
            ->all();
    }

    private function notifyFaculty(
        DocumentRequirement $requirement,
        string $title,
        string $message,
    ): void {
        $recipients = User::query()
            ->where('role', User::ROLE_FACULTY)
            ->when(
                $requirement->program !== null,
                fn ($query) => $query->where('program', $requirement->program),
            )
            ->when(
                $requirement->employment_type !== null,
                fn ($query) => $query->where('employment_type', $requirement->employment_type),
            )
            ->get()
            ->filter(fn (User $faculty): bool => $requirement->isAssignedToFaculty($faculty));

        Notification::send(
            $recipients,
            new AppNoticeNotification(
                $title,
                $message,
                route('requirements.index', [], false),
                'requirement',
                $requirement->id,
            ),
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function facultyMembers(): Collection
    {
        return User::query()
            ->where('role', User::ROLE_FACULTY)
            ->orderBy('name')
            ->get(['id', 'name', 'program']);
    }

    /**
     * @param  array<int, int>  $previousFacultyIds
     * @param  array<int, int>  $currentFacultyIds
     */
    private function recordFacultyTargetsChange(
        DocumentRequirement $requirement,
        int $actorId,
        array $previousFacultyIds,
        array $currentFacultyIds,
    ): void {
        ActivityLog::create([
            'actor_id' => $actorId,
            'event' => 'faculty_targets_changed',
            'subject_type' => class_basename($requirement),
            'subject_id' => $requirement->id,
            'description' => 'Faculty targets for "'.$requirement->title.'" were updated.',
            'properties' => [
                'before' => ['faculty_ids' => $previousFacultyIds],
                'after' => ['faculty_ids' => $currentFacultyIds],
            ],
        ]);
    }
}
