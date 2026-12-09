<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $submissions = DocumentSubmission::query();
        $user = $request->user();
        $deadlineRequirements = DocumentRequirement::query()
            ->orderBy('due_date');
        $assistantFacultyMembers = collect();

        if ($user->role === User::ROLE_FACULTY) {
            $submissions->whereBelongsTo($user, 'faculty');
            $deadlineRequirements
                ->with('targetFaculty:id')
                ->withCount([
                    'documentSubmissions as faculty_submissions_count' => fn ($query) => $query->where('user_id', $user->id),
                ]);
        } elseif ($user->role === User::ROLE_ASSISTANT_QUAMES) {
            $assistantFacultyMembers = in_array($user->program, User::PROGRAMS, true)
                ? User::query()
                    ->where('role', User::ROLE_FACULTY)
                    ->where('program', $user->program)
                    ->get()
                : collect();
            $submissions->whereIn('user_id', $assistantFacultyMembers->modelKeys());
            $deadlineRequirements->with('targetFaculty:id');
        }

        $deadlineRequirements = $deadlineRequirements->get();
        $pendingRequirements = $user->role === User::ROLE_FACULTY
            ? $deadlineRequirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToFaculty($user))
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->faculty_submissions_count === 0)
                ->values()
            : collect();

        if ($user->role === User::ROLE_FACULTY) {
            $deadlineRequirements = $deadlineRequirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToFaculty($user))
                ->values();
        } elseif ($user->role === User::ROLE_ASSISTANT_QUAMES) {
            $deadlineRequirements = $deadlineRequirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->isAssignedToAnyFaculty($assistantFacultyMembers))
                ->values();
        }
        $statusCounts = (clone $submissions)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts[DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL] =
            (int) $statusCounts->get(DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL, 0)
            + (int) $statusCounts->get(DocumentSubmission::STATUS_RECOMMENDED, 0);
        $recommendedCount = (int) $statusCounts->get(DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL, 0);
        $deadlineStatusCounts = [
            'overdue' => $deadlineRequirements->filter(
                fn (DocumentRequirement $requirement): bool => $requirement->deadlineStatus() === 'Overdue',
            )->count(),
            'today' => $deadlineRequirements->filter(
                fn (DocumentRequirement $requirement): bool => $requirement->deadlineStatus() === 'Due today',
            )->count(),
            'upcoming' => $deadlineRequirements->filter(
                fn (DocumentRequirement $requirement): bool => str_starts_with($requirement->deadlineStatus(), 'Due in'),
            )->count(),
        ];
        $recentSubmissions = (clone $submissions)
            ->with(['faculty', 'requirement', 'isoDocumentReference'])
            ->latest('last_submitted_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'deadlineRequirements' => $deadlineRequirements,
            'pendingRequirements' => $pendingRequirements,
            'upcomingRequirements' => $deadlineRequirements
                ->filter(fn (DocumentRequirement $requirement): bool => $requirement->due_date !== null && $requirement->due_date >= today())
                ->take(6),
            'recentSubmissions' => $recentSubmissions,
            'statusCounts' => $statusCounts,
            'deadlineStatusCounts' => $deadlineStatusCounts,
            'submissionSummary' => [
                'total' => (clone $submissions)->count(),
                'pending_review' => (clone $submissions)
                    ->whereIn('status', [
                        DocumentSubmission::STATUS_SUBMITTED,
                        DocumentSubmission::STATUS_UNDER_REVIEW,
                    ])->count(),
                'recommended' => $recommendedCount,
                'needs_correction' => (int) $statusCounts->get(DocumentSubmission::STATUS_NEEDS_CORRECTION, 0),
                'overdue_deadlines' => $deadlineStatusCounts['overdue'],
                'upcoming_deadlines' => $deadlineStatusCounts['upcoming'],
                'today_deadlines' => $deadlineStatusCounts['today'],
                'in_review' => (clone $submissions)->whereIn('status', [
                    DocumentSubmission::STATUS_SUBMITTED,
                    DocumentSubmission::STATUS_UNDER_REVIEW,
                    DocumentSubmission::STATUS_NEEDS_CORRECTION,
                    DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
                    DocumentSubmission::STATUS_RECOMMENDED,
                ])->count(),
                'approved' => (clone $submissions)
                    ->where('status', DocumentSubmission::STATUS_APPROVED)
                    ->count(),
                'early' => (clone $submissions)
                    ->where('status', DocumentSubmission::STATUS_APPROVED)
                    ->where('timeliness_classification', 'Early')
                    ->count(),
                'on_time' => (clone $submissions)
                    ->where('status', DocumentSubmission::STATUS_APPROVED)
                    ->where('timeliness_classification', 'On-time')
                    ->count(),
                'late' => (clone $submissions)
                    ->where('status', DocumentSubmission::STATUS_APPROVED)
                    ->where('timeliness_classification', 'Late')
                    ->count(),
                'corrections' => (clone $submissions)->sum('correction_count'),
            ],
        ]);
    }
}
