<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IsoDocumentReference extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'document_code',
        'title',
        'latest_revision',
        'effective_date',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function documentSubmissions(): HasMany
    {
        return $this->hasMany(DocumentSubmission::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(IsoDocumentReferenceRevision::class)
            ->orderByDesc('id');
    }
}
