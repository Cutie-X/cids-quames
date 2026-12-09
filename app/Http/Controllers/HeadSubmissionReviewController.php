<?php

namespace App\Http\Controllers;

use App\Http\Requests\HeadSubmissionReviewRequest;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Notifications\AppNoticeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HeadSubmissionReviewController extends Controller
{
    public function update(
        HeadSubmissionReviewRequest $request,
        DocumentSubmission $documentSubmission,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $documentSubmission): void {
            $submission = DocumentSubmission::query()
                ->with('requirement')
                ->lockForUpdate()
                ->findOrFail($documentSubmission->id);

            Gate::authorize('headReview', $submission);

            $status = $request->validated('status');
            $approved = $status === DocumentSubmission::STATUS_APPROVED;
            $returnedForCorrection = $status === DocumentSubmission::STATUS_NEEDS_CORRECTION;

            $submission->update([
                'status' => $status,
                'head_remarks' => $request->validated('head_remarks'),
                'head_reviewed_by' => $request->user()->id,
                'approved_at' => $approved ? now() : null,
                'timeliness_classification' => $approved
                    ? $submission->calculateTimelinessClassification()
                    : null,
            ]);

            $submission->histories()->create([
                'action' => DocumentSubmissionHistory::ACTION_HEAD_REVIEW,
                'status' => $status,
                'remarks' => $request->validated('head_remarks') ?: null,
                'actor_id' => $request->user()->id,
                'original_filename' => $submission->original_filename,
                'correction_count' => $submission->correction_count,
            ]);

            $submission->faculty->notify(new AppNoticeNotification(
                $approved
                    ? 'Submission approved'
                    : ($returnedForCorrection ? 'Further corrections requested' : 'Submission rejected'),
                $returnedForCorrection
                    ? 'Further corrections are required for '.$submission->requirement->title.'.'
                    : 'The final review for '.$submission->requirement->title.' is complete.',
                route('submissions.show', $submission, false),
                'submission',
                $submission->id,
            ));
        });

        return redirect()
            ->route('submissions.show', $documentSubmission)
            ->with('status', 'Final review saved.');
    }
}
