@extends('layouts.app')

@section('title', 'Requirements & Deadlines')

@section('content')
<div class="page-heading requirements-page-heading">
    <div>
        <p class="eyebrow mb-2">Academic coordination</p>
        <h1>Requirements &amp; Deadlines</h1>
        <p class="text-secondary mb-0">Review document requirements, due dates, and deadline change history.</p>
    </div>
    @if ($canManageRequirements)
        <a class="btn btn-teal" href="{{ route('requirements.create') }}">Add requirement</a>
    @endif
</div>

@if ($canManageRequirements)
    <div class="resource-tabs requirements-view-tabs mb-4" aria-label="Requirement views">
        <a class="btn {{ $isTrash ? 'btn-soft-blue' : 'btn-teal' }}" href="{{ route('requirements.index') }}">Active requirements</a>
        <a class="btn {{ $isTrash ? 'btn-teal' : 'btn-soft-blue' }}" href="{{ route('requirements.index', ['trash' => 1]) }}">Trash</a>
    </div>
@endif

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<div class="requirements-list">
@forelse ($requirements as $requirement)
    <article class="content-card requirement-card {{ $isTrash ? 'requirement-card-inactive' : 'requirement-card-active' }}">
        <div class="requirement-card-heading">
            <div>
                <div class="requirement-meta">
                    <span class="requirement-state-badge {{ $isTrash ? 'requirement-state-inactive' : 'requirement-state-active' }}">
                        {{ $isTrash ? 'In trash' : 'Active' }}
                    </span>
                    <span class="role-badge">{{ $requirement->program ?? 'All programs' }}</span>
                    <span>{{ $requirement->employment_type ?? 'All employment types' }}</span>
                    <span>{{ $requirement->semester ?? 'All semesters' }}</span>
                    <span>{{ $requirement->document_type }}</span>
                    <span>{{ $requirement->academic_period }}</span>
                </div>
                <h2 class="h5 mb-2">{{ $requirement->title }}</h2>
                @if ($requirement->subjects)
                    <p class="text-secondary small mb-2">Subjects: {{ $requirement->subjects }}</p>
                @endif
                @if ($canManageRequirements && $requirement->targetFaculty->isNotEmpty())
                    <p class="text-secondary small mb-2">Assigned faculty: {{ $requirement->targetFaculty->pluck('name')->join(', ') }}</p>
                @endif
                @if ($requirement->description)
                    <p class="text-secondary mb-0">{{ $requirement->description }}</p>
                @endif
                @if ($isFaculty)
                    <span class="status-pill requirement-submission-state {{ $requirement->faculty_submissions_count === 0 ? 'status-submitted' : 'status-approved' }}">
                        {{ $requirement->faculty_submissions_count === 0 ? 'Pending submission' : 'Submitted' }}
                    </span>
                @endif
            </div>
            <div class="requirement-due-date requirement-deadline-panel">
                <div class="requirement-deadline-info">
                    <span>Due date</span>
                    <strong>{{ $requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</strong>
                    <span class="deadline-status {{ $requirement->deadlineStatusClass() }}">{{ $requirement->deadlineStatus() }}</span>
                </div>
                @if ($canManageRequirements)
                    <div class="requirement-deadline-actions">
                        @unless ($isTrash)
                            <a class="btn btn-outline-teal btn-sm requirement-edit-action" href="{{ route('requirements.edit', $requirement) }}">Edit requirement</a>
                            <form class="requirement-card-action" method="POST" action="{{ route('requirements.destroy', $requirement) }}" onsubmit="return confirm('Move this requirement to trash?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" type="submit">Move to Trash</button>
                            </form>
                        @else
                            <form class="requirement-card-action" method="POST" action="{{ route('requirements.restore', $requirement->id) }}">
                                @csrf
                                <button class="btn btn-outline-teal btn-sm" type="submit">Restore</button>
                            </form>
                        @endunless
                    </div>
                @endif
            </div>
        </div>

        @if ($requirement->deadlineChangeLogs->isNotEmpty())
            <details class="deadline-history requirement-deadline-history">
                <summary>Deadline history ({{ $requirement->deadlineChangeLogs->count() }})</summary>
                <div class="history-list">
                    @foreach ($requirement->deadlineChangeLogs as $change)
                        <div class="history-entry requirement-history-entry">
                            <div>
                                <strong>{{ $change->previous_due_date?->format('M j, Y') ?? 'No deadline' }} <span aria-hidden="true">→</span> {{ $change->new_due_date?->format('M j, Y') ?? 'No deadline' }}</strong>
                                <p class="text-secondary mb-1">{{ $change->reason }}</p>
                                <small class="text-secondary">Changed by {{ $change->changedBy->name }} · {{ $change->created_at->format('M j, Y') }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>
        @else
            <div class="deadline-history requirement-deadline-history-empty text-secondary">No deadline changes recorded.</div>
        @endif
    </article>
@empty
    <section class="content-card empty-state">
        <span class="empty-state-mark" aria-hidden="true">R</span>
        <h2 class="h5">{{ $isTrash ? 'Trash is empty' : 'No requirements have been posted' }}</h2>
        <p class="text-secondary mb-0">New requirements and due dates will appear here.</p>
    </section>
@endforelse
</div>
@endsection
