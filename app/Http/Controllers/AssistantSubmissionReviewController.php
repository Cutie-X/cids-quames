<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssistantSubmissionReviewRequest;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class AssistantSubmissionReviewController extends Controller
{
    public function update(
        AssistantSubmissionReviewRequest $request,
        DocumentSubmission $documentSubmission,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $documentSubmission): void {
            $submission = DocumentSubmission::query()
                ->lockForUpdate()
                ->findOrFail($documentSubmission->id);

            Gate::authorize('assistantReview', $submission);

            $attributes = $request->validated();
            $annotations = $attributes['annotations'] ?? [];
            unset($attributes['annotations']);

            $submission->update([
                ...$attributes,
                'assistant_reviewed_by' => $request->user()->id,
            ]);

            $submission->histories()->create([
                'action' => $attributes['status'] === DocumentSubmission::STATUS_NEEDS_CORRECTION
                    ? DocumentSubmissionHistory::ACTION_RETURNED_FOR_CORRECTION
                    : DocumentSubmissionHistory::ACTION_ASSISTANT_REVIEW,
                'status' => $attributes['status'],
                'remarks' => ($attributes['assistant_remarks'] ?? null) ?: null,
                'annotations' => $annotations,
                'actor_id' => $request->user()->id,
                'original_filename' => $submission->original_filename,
                'file_path' => $submission->file_path,
                'correction_count' => $submission->correction_count,
            ]);

            $status = $attributes['status'];
            $submission->faculty->notify(new AppNoticeNotification(
                $status === DocumentSubmission::STATUS_NEEDS_CORRECTION
                    ? 'Corrections requested'
                    : 'Assistant review updated',
                'Your submission for '.$submission->requirement->title.' is now '.str_replace('_', ' ', $status).'.',
                route('submissions.show', $submission, false),
                'submission',
                $submission->id,
            ));

            if ($status === DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL) {
                Notification::send(
                    User::query()
                        ->where('role', User::ROLE_HEAD_QUAMES)
                        ->get(),
                    new AppNoticeNotification(
                        'Submission ready for final review',
                        $submission->faculty->name.' has a submission awaiting your decision.',
                        route('submissions.show', $submission, false),
                        'submission',
                        $submission->id,
                    ),
                );
            }
        });

        return redirect()
            ->route('submissions.show', $documentSubmission)
            ->with('status', 'Assistant review saved.');
    }
}
