<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentSubmission extends Model
{
    use SoftDeletes;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_NEEDS_CORRECTION = 'needs_correction';

    public const STATUS_RECOMMENDED_FOR_APPROVAL = 'recommended_for_approval';

    public const STATUS_RECOMMENDED = 'recommended';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_NEEDS_CORRECTION,
        self::STATUS_RECOMMENDED_FOR_APPROVAL,
        self::STATUS_RECOMMENDED,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    public const ASSISTANT_STATUSES = [
        self::STATUS_UNDER_REVIEW,
        self::STATUS_NEEDS_CORRECTION,
        self::STATUS_RECOMMENDED_FOR_APPROVAL,
    ];

    public const FINAL_STATUSES = [
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    public const HEAD_REVIEW_STATUSES = [
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_NEEDS_CORRECTION,
    ];

    public const ISO_VALIDATED = 'Validated';

    public const ISO_REVISION_MISMATCH = 'Revision Mismatch';

    public const ISO_VALIDATION_STATUSES = [
        self::ISO_VALIDATED,
        self::ISO_REVISION_MISMATCH,
    ];

    public const TIMELINESS_CLASSIFICATIONS = ['Early', 'On-time', 'Late'];

    protected $fillable = [
        'user_id',
        'document_requirement_id',
        'iso_document_reference_id',
        'selected_iso_revision',
        'iso_validation_status',
        'file_path',
        'original_filename',
        'status',
        'initial_submitted_at',
        'last_submitted_at',
        'correction_count',
        'timeliness_classification',
        'assistant_remarks',
        'assistant_reviewed_by',
        'head_remarks',
        'head_reviewed_by',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_submitted_at' => 'datetime',
            'last_submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'correction_count' => 'integer',
        ];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(DocumentRequirement::class, 'document_requirement_id')->withTrashed();
    }

    public function isoDocumentReference(): BelongsTo
    {
        return $this->belongsTo(IsoDocumentReference::class)->withTrashed();
    }

    public function assistantReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_reviewed_by')->withTrashed();
    }

    public function headReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_reviewed_by')->withTrashed();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(DocumentSubmissionHistory::class)
            ->latest('created_at')
            ->latest('id');
    }

    public function calculateTimelinessClassification(): ?string
    {
        if ($this->initial_submitted_at === null || $this->requirement?->due_date === null) {
            return null;
        }

        $submittedDate = $this->initial_submitted_at->toDateString();
        $dueDate = $this->requirement->due_date->toDateString();

        return match (true) {
            $submittedDate < $dueDate => 'Early',
            $submittedDate === $dueDate => 'On-time',
            default => 'Late',
        };
    }

    public function recalculateTimelinessClassification(): void
    {
        $this->timeliness_classification = $this->calculateTimelinessClassification();
        $this->save();
    }

    public function deadlineStatus(): string
    {
        return $this->requirement->deadlineStatus();
    }

    public function deadlineStatusClass(): string
    {
        return $this->requirement->deadlineStatusClass();
    }
}
