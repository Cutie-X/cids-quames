@extends('layouts.app')

@section('title', 'Submissions')

@section('content')
<div class="page-heading submission-page-heading">
    <div>
        <p class="eyebrow mb-2">Workspace</p>
        <h1>Document submissions</h1>
        <p class="text-secondary mb-0">
            @if (auth()->user()->role === \App\Models\User::ROLE_FACULTY)
                Track your submissions, reviews, and required corrections.
            @elseif (auth()->user()->role === \App\Models\User::ROLE_ASSISTANT_QUAMES)
                Review submissions and verify document references before recommendation.
            @else
                Review recommended submissions and record final decisions.
            @endif
        </p>
    </div>
    @if ($canCreate)
        <a class="btn btn-teal" href="{{ route('submissions.create') }}">New submission</a>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if (auth()->user()->role === \App\Models\User::ROLE_FACULTY)
    <div class="resource-tabs mb-4" aria-label="Submission views">
        <a class="btn {{ $isTrash ? 'btn-soft-blue' : 'btn-teal' }}" href="{{ route('submissions.index') }}">Active submissions</a>
        <a class="btn {{ $isTrash ? 'btn-teal' : 'btn-soft-blue' }}" href="{{ route('submissions.index', ['trash' => 1]) }}">Trash</a>
    </div>
@endif

@if (auth()->user()->role === \App\Models\User::ROLE_FACULTY && ! $isTrash)
    <section class="content-card submission-pending-card mb-4">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Pending requirements</h2>
                <p class="text-secondary mb-0">Requirements for your program without a submission yet.</p>
            </div>
        </div>
        @if ($pendingRequirements->isEmpty())
            <p class="text-secondary mb-0">All applicable requirements have a submission.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle deadline-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Deliverable</th>
                            <th scope="col">Due date</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingRequirements as $requirement)
                            <tr>
                                <td><strong>{{ $requirement->title }}</strong><div class="text-secondary small">{{ $requirement->academic_period }}</div></td>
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

<section class="content-card submission-list-card">
    <form method="GET" action="{{ route('submissions.index') }}" class="submission-filter submission-filter-form mb-4">
        <div class="submission-filter-field">
            <label for="status" class="form-label">Filter by status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-outline-teal">Apply filter</button>
    </form>

    @if ($submissions->isEmpty())
        <div class="empty-state submission-empty-state">
            <span class="empty-state-mark" aria-hidden="true">S</span>
            <h2 class="h5">{{ $isTrash ? 'Trash is empty' : 'No submissions found' }}</h2>
            <p class="text-secondary mb-0">Submissions matching this view will appear here.</p>
        </div>
    @else
        <div class="table-responsive submission-table-scroll">
            <table class="table align-middle submission-table mb-0">
                <thead>
                    <tr>
                        @if (auth()->user()->role !== \App\Models\User::ROLE_FACULTY)
                            <th scope="col">Faculty</th>
                        @endif
                        <th scope="col">Requirement</th>
                        <th scope="col">ISO reference</th>
                        <th scope="col">Submission status</th>
                        <th scope="col">Deadline status</th>
                        <th scope="col">Timeliness classification</th>
                        <th scope="col">Correction frequency</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($submissions as $submission)
                        <tr>
                            @if (auth()->user()->role !== \App\Models\User::ROLE_FACULTY)
                                <td>
                                    <strong>{{ $submission->faculty->name }}</strong>
                                    <div class="text-secondary small">{{ $submission->faculty->program }}</div>
                                </td>
                            @endif
                            <td>
                                <strong>{{ $submission->requirement->title }}</strong>
                                <div class="text-secondary small">{{ $submission->requirement->academic_period }} · {{ $submission->requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</div>
                            </td>
                            <td>
                                <strong>{{ $submission->isoDocumentReference->document_code }}</strong>
                                <div class="text-secondary small">Selected {{ $submission->selected_iso_revision }}</div>
                                <span class="iso-status {{ $submission->iso_validation_status === \App\Models\DocumentSubmission::ISO_VALIDATED ? 'iso-valid' : 'iso-mismatch' }}">{{ $submission->iso_validation_status }}</span>
                            </td>
                            <td><span class="status-pill status-{{ str_replace('_', '-', $submission->status) }}">{{ str_replace('_', ' ', ucfirst($submission->status)) }}</span></td>
                            <td>
                                <span class="deadline-status {{ $submission->deadlineStatusClass() }}">{{ $submission->deadlineStatus() }}</span>
                            </td>
                            <td>
                                <span class="metric-caption">Timeliness classification</span>
                                <strong>{{ $submission->timeliness_classification ?? 'Pending approval' }}</strong>
                            </td>
                            <td>
                                <span class="metric-caption">Correction frequency</span>
                                <strong>{{ $submission->correction_count }}</strong>
                            </td>
                            <td class="text-end submission-action-cell">
                                @if ($isTrash)
                                    @can('restore', $submission)
                                        <form method="POST" action="{{ route('submissions.restore', $submission->id) }}">
                                            @csrf
                                            <button class="btn btn-outline-teal btn-sm" type="submit">Restore</button>
                                        </form>
                                    @else
                                        <span class="text-secondary small">Not restorable</span>
                                    @endcan
                                @else
                                    <a class="btn btn-outline-teal btn-sm" href="{{ route('submissions.show', $submission) }}">Open</a>
                                    @can('delete', $submission)
                                        <form class="d-inline" method="POST" action="{{ route('submissions.destroy', $submission) }}" onsubmit="return confirm('Move this submission to trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Move to Trash</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $submissions->links() }}</div>
    @endif
</section>
@endsection
