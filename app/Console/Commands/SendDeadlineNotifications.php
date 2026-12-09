<?php

namespace App\Console\Commands;

use App\Models\DocumentRequirement;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-deadline-notifications')]
#[Description('Notify faculty about missing requirements due within three days or overdue')]
class SendDeadlineNotifications extends Command
{
    public function handle(): int
    {
        $today = today();
        $windowEnd = $today->copy()->addDays(3);
        $notifiedCount = 0;

        DocumentRequirement::query()
            ->with('targetFaculty:id')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $windowEnd)
            ->orderBy('due_date')
            ->chunkById(100, function ($requirements) use ($today, &$notifiedCount): void {
                foreach ($requirements as $requirement) {
                    $daysUntilDue = (int) $today->diffInDays($requirement->due_date, false);
                    $reminderType = $daysUntilDue < 0
                        ? 'overdue'
                        : ($daysUntilDue === 0 ? 'due-today' : 'days-'.$daysUntilDue);
                    $deduplicationKey = sprintf(
                        'requirement:%s:%s:%s',
                        $requirement->id,
                        $requirement->due_date->toDateString(),
                        $reminderType,
                    );
                    $targetFacultyIds = $requirement->targetFaculty->modelKeys();

                    User::query()
                        ->where('role', User::ROLE_FACULTY)
                        ->when(
                            $requirement->program !== null,
                            fn ($query) => $query->where('program', $requirement->program),
                        )
                        ->when(
                            $requirement->employment_type !== null,
                            fn ($query) => $query->where('employment_type', $requirement->employment_type),
                        )
                        ->when(
                            $targetFacultyIds !== [],
                            fn ($query) => $query->whereKey($targetFacultyIds),
                        )
                        ->whereDoesntHave('documentSubmissions', function ($query) use ($requirement): void {
                            $query->where('document_requirement_id', $requirement->id);
                        })
                        ->chunkById(100, function ($facultyMembers) use (
                            $requirement,
                            $daysUntilDue,
                            $deduplicationKey,
                            &$notifiedCount,
                        ): void {
                            foreach ($facultyMembers->filter(
                                fn (User $faculty): bool => $requirement->isAssignedToFaculty($faculty),
                            ) as $faculty) {
                                $alreadyNotified = $faculty->notifications()
                                    ->where('type', AppNoticeNotification::class)
                                    ->where('data->deduplication_key', $deduplicationKey)
                                    ->exists();

                                if ($alreadyNotified) {
                                    continue;
                                }

                                $message = match (true) {
                                    $daysUntilDue < 0 => $requirement->title.' is overdue.',
                                    $daysUntilDue === 0 => $requirement->title.' is due today.',
                                    default => $requirement->title.' is due in '.$daysUntilDue
                                        .($daysUntilDue === 1 ? ' day.' : ' days.'),
                                };

                                $faculty->notify(new AppNoticeNotification(
                                    $daysUntilDue < 0 ? 'Requirement overdue' : 'Deadline reminder',
                                    $message,
                                    route('requirements.index', [], false),
                                    'deadline',
                                    $requirement->id,
                                    $deduplicationKey,
                                ));
                                $notifiedCount++;
                            }
                        });
                }
            });

        $this->info("Sent {$notifiedCount} deadline notification(s).");

        return self::SUCCESS;
    }
}
