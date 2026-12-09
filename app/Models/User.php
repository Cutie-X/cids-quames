<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'program', 'employment_type', 'subject_assignments'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_HEAD_QUAMES = 'head_quames';

    public const ROLE_ASSISTANT_QUAMES = 'assistant_quames';

    public const ROLE_FACULTY = 'faculty';

    public const PROGRAMS = ['BSIT', 'BSIS'];

    public const EMPLOYMENT_TYPES = ['Regular', 'Part-Time'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_HEAD_QUAMES => 'Head QUAMES',
            self::ROLE_ASSISTANT_QUAMES => 'Assistant QUAMES',
            default => 'Faculty',
        };
    }

    public function documentSubmissions(): HasMany
    {
        return $this->hasMany(DocumentSubmission::class);
    }

    /**
     * @return array<int, string>
     */
    public function assignedSubjectCodes(): array
    {
        return self::normalizeSubjectAssignments($this->subject_assignments);
    }

    /**
     * @return array<int, string>
     */
    public static function normalizeSubjectAssignments(?string $assignments): array
    {
        $subjects = preg_split('/[,;\r\n]+/u', $assignments ?? '') ?: [];

        return collect($subjects)
            ->map(fn (string $subject): string => mb_strtolower(trim($subject)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
