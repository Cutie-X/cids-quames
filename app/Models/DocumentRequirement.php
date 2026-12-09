<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class DocumentRequirement extends Model
{
    use SoftDeletes;

    public const STANDARD_DOCUMENT_TYPES = [
        'Faculty Loading',
        'Workload',
        'Syllabus',
        'Table of Specifications (TOS)',
        'Test Questionnaire (TQ)',
        'Report of Grades',
        'SPAR',
        'Class Records',
    ];

    public const SEMESTERS = ['First Semester', 'Second Semester', 'Summer'];

    protected $fillable = [
        'title',
        'document_type',
        'academic_period',
        'semester',
        'program',
        'employment_type',
        'subjects',
        'due_date',
        'description',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function deadlineChangeLogs(): HasMany
    {
        return $this->hasMany(DeadlineChangeLog::class)->latest('created_at');
    }

    public function documentSubmissions(): HasMany
    {
        return $this->hasMany(DocumentSubmission::class);
    }

    public function targetFaculty(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_requirement_user')
            ->withTrashed()
            ->where('role', User::ROLE_FACULTY);
    }

    public function isAssignedToFaculty(User $faculty): bool
    {
        if ($faculty->role !== User::ROLE_FACULTY) {
            return false;
        }

        if (
            ($this->program !== null && $this->program !== $faculty->program)
            || ($this->employment_type !== null && $this->employment_type !== $faculty->employment_type)
        ) {
            return false;
        }

        $targetFacultyIds = $this->targetFaculty->modelKeys();

        if ($targetFacultyIds !== [] && ! in_array($faculty->id, $targetFacultyIds, true)) {
            return false;
        }

        $requiredSubjects = User::normalizeSubjectAssignments($this->subjects);

        return $requiredSubjects === []
            || array_intersect($requiredSubjects, $faculty->assignedSubjectCodes()) !== [];
    }

    /**
     * @param  Collection<int, User>  $facultyMembers
     */
    public function isAssignedToAnyFaculty(Collection $facultyMembers): bool
    {
        return $facultyMembers->contains(
            fn (User $faculty): bool => $this->isAssignedToFaculty($faculty),
        );
    }

    /**
     * @return Collection<int, self>
     */
    public static function availableToFaculty(User $faculty): Collection
    {
        return self::query()
            ->with('targetFaculty:id,name')
            ->orderBy('due_date')
            ->get()
            ->filter(fn (self $requirement): bool => $requirement->isAssignedToFaculty($faculty))
            ->values();
    }

    public function deadlineStatus(): string
    {
        if ($this->due_date === null) {
            return 'No deadline set';
        }

        $today = today()->toDateString();
        $dueDate = $this->due_date->toDateString();

        if ($dueDate < $today) {
            return 'Overdue';
        }

        if ($dueDate === $today) {
            return 'Due today';
        }

        $daysUntilDue = (int) today()->diffInDays($this->due_date, false);

        return "Due in {$daysUntilDue} days";
    }

    public function deadlineStatusClass(): string
    {
        if ($this->due_date === null) {
            return 'deadline-upcoming';
        }

        return match ($this->deadlineStatus()) {
            'Overdue' => 'deadline-overdue',
            'Due today' => 'deadline-today',
            default => 'deadline-upcoming',
        };
    }
}
