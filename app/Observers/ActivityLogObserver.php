<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\DeadlineChangeLog;
use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\IsoDocumentReference;
use App\Models\IsoDocumentReferenceRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class ActivityLogObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', [
            'after' => $this->snapshot($model),
        ]);
    }

    public function updated(Model $model): void
    {
        $changes = Arr::only($model->getChanges(), $this->trackedFields($model));

        if ($changes === []) {
            return;
        }

        $before = [];

        foreach (array_keys($changes) as $attribute) {
            $before[$attribute] = $model->getRawOriginal($attribute);
        }

        $this->record($model, 'updated', [
            'before' => $before,
            'after' => $changes,
        ]);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', [
            'before' => $this->snapshot($model),
        ]);
    }

    public function restored(Model $model): void
    {
        $this->record($model, 'restored', [
            'after' => $this->snapshot($model),
        ]);
    }

    public function forceDeleted(Model $model): void
    {
        $this->record($model, 'force_deleted', [
            'before' => $this->snapshot($model),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function trackedFields(Model $model): array
    {
        return match ($model::class) {
            User::class => ['name', 'email', 'role', 'program', 'employment_type', 'subject_assignments'],
            DocumentRequirement::class => [
                'title',
                'document_type',
                'academic_period',
                'semester',
                'program',
                'employment_type',
                'subjects',
                'due_date',
            ],
            DocumentSubmission::class => [
                'user_id',
                'document_requirement_id',
                'iso_document_reference_id',
                'selected_iso_revision',
                'status',
                'iso_validation_status',
                'correction_count',
                'timeliness_classification',
            ],
            DocumentSubmissionHistory::class => [
                'document_submission_id',
                'action',
                'status',
                'remarks',
                'actor_id',
                'original_filename',
                'correction_count',
                'previous_timeliness_classification',
                'new_timeliness_classification',
                'previous_due_date',
                'new_due_date',
            ],
            Announcement::class => ['title', 'program', 'attachment_name', 'published_at'],
            IsoDocumentReference::class => [
                'document_code',
                'title',
                'latest_revision',
                'effective_date',
                'is_active',
            ],
            IsoDocumentReferenceRevision::class => [
                'iso_document_reference_id',
                'document_code',
                'title',
                'revision',
                'effective_date',
            ],
            DeadlineChangeLog::class => [
                'document_requirement_id',
                'previous_due_date',
                'new_due_date',
                'reason',
                'changed_by',
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Model $model): array
    {
        return Arr::only($model->getAttributes(), $this->trackedFields($model));
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function record(Model $model, string $event, array $properties): void
    {
        $subjectLabel = match ($model::class) {
            User::class => 'User account',
            DocumentRequirement::class => 'Document requirement',
            DocumentSubmission::class => 'Document submission',
            DocumentSubmissionHistory::class => 'Submission history',
            Announcement::class => 'Announcement',
            IsoDocumentReference::class => 'ISO reference',
            IsoDocumentReferenceRevision::class => 'ISO reference revision',
            DeadlineChangeLog::class => 'Deadline change',
            default => class_basename($model),
        };
        $subjectName = match (true) {
            $model instanceof User => $model->name,
            $model instanceof DocumentRequirement => $model->title,
            $model instanceof DocumentSubmission => 'Submission #'.$model->getKey(),
            $model instanceof DocumentSubmissionHistory => 'Submission history #'.$model->getKey(),
            $model instanceof Announcement => $model->title,
            $model instanceof IsoDocumentReference => $model->document_code,
            $model instanceof IsoDocumentReferenceRevision => $model->document_code.' revision '.$model->revision,
            $model instanceof DeadlineChangeLog => 'Deadline change #'.$model->getKey(),
            default => '#'.$model->getKey(),
        };
        $verb = match ($event) {
            'created' => 'was created',
            'updated' => 'was updated',
            'deleted' => 'was moved to trash',
            'restored' => 'was restored',
            'force_deleted' => 'was permanently deleted',
            default => 'was changed',
        };

        ActivityLog::create([
            'actor_id' => Auth::id(),
            'event' => $event,
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'description' => $subjectLabel.' "'.$subjectName.'" '.$verb.'.',
            'properties' => $properties,
        ]);
    }
}
