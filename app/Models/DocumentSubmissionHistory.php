<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSubmissionHistory extends Model
{
    public const ACTION_RETURNED_FOR_CORRECTION = 'returned_for_correction';

    public const ACTION_RESUBMITTED = 'resubmitted';

    public const ACTION_ASSISTANT_REVIEW = 'assistant_review';

    public const ACTION_HEAD_REVIEW = 'head_review';

    public const ACTION_TIMELINESS_RECALCULATED = 'timeliness_recalculated';

    public const ANNOTATION_TYPES = ['pen', 'circle', 'note'];

    public const ANNOTATION_COLORS = [
        '#dc2626',
        '#2563eb',
        '#16a34a',
        '#9333ea',
    ];

    protected $fillable = [
        'document_submission_id',
        'action',
        'status',
        'remarks',
        'annotations',
        'actor_id',
        'original_filename',
        'file_path',
        'correction_count',
        'previous_timeliness_classification',
        'new_timeliness_classification',
        'previous_due_date',
        'new_due_date',
    ];

    protected function casts(): array
    {
        return [
            'correction_count' => 'integer',
            'annotations' => 'array',
            'previous_due_date' => 'date',
            'new_due_date' => 'date',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(DocumentSubmission::class, 'document_submission_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }
}
