<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoDocumentReferenceRevision extends Model
{
    protected $fillable = [
        'iso_document_reference_id',
        'document_code',
        'title',
        'revision',
        'effective_date',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(IsoDocumentReference::class)->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }
}
