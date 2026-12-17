@extends('layouts.app')

@section('title', 'Overview')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow mb-2">{{ $user->roleLabel() }} workspace</p>
        @if ($user->role === \App\Models\User::ROLE_HEAD_QUAMES)
            <h1>Leadership Overview</h1>
            <p class="text-secondary mb-0">A central view for QUAMES operations and program quality activities.</p>
        @elseif ($user->role === \App\Models\User::ROLE_ASSISTANT_QUAMES)
            <h1>Coordination Overview</h1>
            <p class="text-secondary mb-0">Your workspace for coordinating submissions and supporting faculty.</p>
        @else
            <h1>Faculty Workspace</h1>
            <p class="text-secondary mb-0">Your workspace for program information and presentation submissions.</p>
        @endif
    </div>
    <span class="role-badge">{{ $user->roleLabel() }}</span>
</div>

<section class="dashboard-summary mb-4" aria-label="Submission summary">
    <article class="metric-card">
        <span class="metric-card-label">Total submissions</span>
        <strong>{{ $submissionSummary['total'] }}</strong>
        <small>Active records</small>
    </article>
    <article class="metric-card metric-card-pending">
        <span class="metric-card-label">Pending review</span>
        <strong>{{ $submissionSummary['pending_review'] }}</strong>
        <small>Submitted or under review</small>
    </article>
    <article class="metric-card metric-card-blue">
        <span class="metric-card-label">Recommended</span>
        <strong>{{ $submissionSummary['recommended'] }}</strong>
        <small>Awaiting final decision</small>
    </article>
    <article class="metric-card metric-card-approved">
        <span class="metric-card-label">Approved</span>
        <strong>{{ $submissionSummary['approved'] }}</strong>
        <small>Final decisions</small>
    </article>
    <article class="metric-card metric-card-correction">
        <span class="metric-card-label">Needs correction</span>
        <strong>{{ $submissionSummary['needs_correction'] }}</strong>
        <small>Returned to faculty</small>
    </article>
    <article class="metric-card metric-card-blue metric-card-deadlines">
        <span class="metric-card-label">Overdue / upcoming deadlines</span>
        <strong>{{ $submissionSummary['overdue_deadlines'] }} / {{ $submissionSummary['upcoming_deadlines'] }}</strong>
        <small>Overdue / upcoming · {{ $submissionSummary['today_deadlines'] }} due today</small>
    </article>
</section>

<section class="dashboard-grid mb-4">
    <article class="content-card">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Submission status</h2>
                <p class="text-secondary mb-0">Current review pipeline</p>
            </div>
        </div>
        <div class="breakdown-list">
            @foreach ([
                \App\Models\DocumentSubmission::STATUS_SUBMITTED => 'Submitted',
                \App\Models\DocumentSubmission::STATUS_UNDER_REVIEW => 'Under review',
                \App\Models\DocumentSubmission::STATUS_NEEDS_CORRECTION => 'Needs correction',
                \App\Models\DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL => 'Recommended',
                \App\Models\DocumentSubmission::STATUS_APPROVED => 'Approved',
                \App\Models\DocumentSubmission::STATUS_REJECTED => 'Rejected',
            ] as $status => $label)
                <div class="breakdown-row">
                    <span class="breakdown-label">
                        <span class="status-indicator status-indicator-{{ str_replace('_', '-', $status) }}" aria-hidden="true"></span>
                        {{ $label }}
                    </span>
                    <strong class="breakdown-count">{{ $statusCounts->get($status, 0) }}</strong>
                </div>
            @endforeach
        </div>
    </article>
    <article class="content-card">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Compliance &amp; deadlines</h2>
                <p class="text-secondary mb-0">Head QUAMES requirements</p>
            </div>
        </div>
        <div class="deadline-breakdown">
            <div class="deadline-breakdown-row"><span class="deadline-dot deadline-dot-overdue" aria-hidden="true"></span><span class="deadline-breakdown-label">Overdue</span><strong class="breakdown-count">{{ $deadlineStatusCounts['overdue'] }}</strong></div>
            <div class="deadline-breakdown-row"><span class="deadline-dot deadline-dot-today" aria-hidden="true"></span><span class="deadline-breakdown-label">Due today</span><strong class="breakdown-count">{{ $deadlineStatusCounts['today'] }}</strong></div>
            <div class="deadline-breakdown-row"><span class="deadline-dot deadline-dot-upcoming" aria-hidden="true"></span><span class="deadline-breakdown-label">Upcoming</span><strong class="breakdown-count">{{ $deadlineStatusCounts['upcoming'] }}</strong></div>
        </div>
    </article>
</section>

@if ($user->role === \App\Models\User::ROLE_FACULTY)
    <section class="content-card mb-4">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Requirements to submit</h2>
                <p class="text-secondary mb-0">Deliverables matching your program that do not yet have a submission.</p>
            </div>
            <a class="btn btn-soft-blue" href="{{ route('requirements.index') }}">All requirements</a>
        </div>
        @if ($pendingRequirements->isEmpty())
            <p class="text-secondary mb-0">All applicable requirements have a submission.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle deadline-table dashboard-requirements-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Deliverable</th>
                            <th scope="col">Academic period</th>
                            <th scope="col">Due date</th>
                            <th scope="col">Time remaining</th>
                            <th scope="col"><span class="visually-hidden">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingRequirements as $requirement)
                            <tr>
                                <td><strong>{{ $requirement->title }}</strong><div class="text-secondary small">{{ $requirement->program ?? 'All programs' }}</div></td>
                                <td>{{ $requirement->academic_period }}</td>
                                <td>{{ $requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</td>
                                <td><span class="deadline-status {{ $requirement->deadlineStatusClass() }}">{{ $requirement->deadlineStatus() }}</span></td>
                                <td class="text-end"><a class="btn btn-outline-teal btn-sm" href="{{ route('submissions.create', ['document_requirement_id' => $requirement->id]) }}">Submit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif

<section class="content-card submission-summary mb-4">
    <div class="section-heading">
        <div>
            <h2 class="h5 mb-1">Recent submissions</h2>
            <p class="text-secondary mb-0">Timeliness and Correction frequency remain separate.</p>
        </div>
        <a class="btn btn-soft-blue" href="{{ route('submissions.index') }}">View submissions</a>
    </div>
    @if ($recentSubmissions->isEmpty())
        <div class="dashboard-empty">No submissions have been added yet.</div>
    @else
        <div class="table-responsive">
            <table class="table align-middle dashboard-table mb-0">
                <thead>
                    <tr>
                        @if ($user->role !== \App\Models\User::ROLE_FACULTY)<th scope="col">Faculty</th>@endif
                        <th scope="col">Requirement</th>
                        <th scope="col">Status</th>
                        <th scope="col">Due date</th>
                        <th scope="col">Timeliness</th>
                        <th scope="col">Corrections</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentSubmissions as $submission)
                        <tr>
                            @if ($user->role !== \App\Models\User::ROLE_FACULTY)
                                <td><strong>{{ $submission->faculty->name }}</strong><div class="text-secondary small">{{ $submission->faculty->program }}</div></td>
                            @endif
                            <td><strong>{{ $submission->requirement->title }}</strong><div class="text-secondary small">{{ $submission->isoDocumentReference->document_code }}</div></td>
                            <td><span class="status-pill status-{{ str_replace('_', '-', $submission->status) }}">{{ str_replace('_', ' ', ucfirst($submission->status)) }}</span></td>
                            <td class="dashboard-due-cell"><strong>{{ $submission->requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</strong><div><span class="deadline-status {{ $submission->deadlineStatusClass() }}">{{ $submission->deadlineStatus() }}</span></div></td>
                            <td><span class="dashboard-timeliness">{{ $submission->timeliness_classification ?? 'Pending approval' }}</span></td>
                            <td><strong class="dashboard-correction-count">{{ $submission->correction_count }}</strong></td>
                            <td class="text-end"><a class="btn btn-outline-teal btn-sm" href="{{ route('submissions.show', $submission) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="content-card dashboard-deadlines">
    <div class="section-heading">
        <div>
            <h2 class="h5 mb-1">Upcoming requirements &amp; deadlines</h2>
            <p class="text-secondary mb-0">Deliverables and due dates set by Head QUAMES.</p>
        </div>
        <a class="btn btn-soft-blue" href="{{ route('requirements.index') }}">View all</a>
    </div>
    @if ($upcomingRequirements->isEmpty())
        <p class="text-secondary mb-0">No upcoming requirements have been assigned or posted.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0 deadline-table dashboard-deadlines-table">
                <thead>
                    <tr>
                        <th scope="col">Requirement</th>
                        <th scope="col">Scope</th>
                        <th scope="col">Due date</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($upcomingRequirements as $requirement)
                        <tr>
                            <td><strong>{{ $requirement->title }}</strong><div class="text-secondary small">{{ $requirement->academic_period }}</div></td>
                            <td>{{ $requirement->program ?? 'All programs' }}</td>
                            <td><strong>{{ $requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</strong></td>
                            <td><span class="deadline-status {{ $requirement->deadlineStatusClass() }}">{{ $requirement->deadlineStatus() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
