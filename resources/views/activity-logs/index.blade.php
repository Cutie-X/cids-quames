@extends('layouts.app')

@section('title', 'System activity')

@section('content')
<div class="page-heading activity-logs-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES / Administration</p>
        <h1>System activity</h1>
        <p class="text-secondary mb-0">Review account, requirement, submission, announcement, deadline, and ISO registry changes.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('dashboard') }}">Back to overview</a>
</div>

@forelse ($activityLogs as $activityLog)
    <article class="content-card activity-log-card mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 activity-log-header">
            <div class="activity-log-actor-event">
                <span class="role-badge activity-log-actor">{{ $activityLog->actor?->name ?? 'System' }}</span>
                <span class="activity-log-event">{{ str_replace('_', ' ', $activityLog->event) }}</span>
            </div>
            @php($displayedAt = $activityLog->created_at->copy()->timezone(config('app.display_timezone')))
            <time class="text-secondary activity-log-timestamp" datetime="{{ $activityLog->created_at->toIso8601String() }}">
                {{ $displayedAt->format('M j, Y g:i A P') }}
            </time>
        </div>
        <p class="activity-log-description mt-3 mb-0">{{ $activityLog->description }}</p>
        @if ($activityLog->properties)
            <details class="deadline-history activity-log-details mt-3">
                <summary>Recorded change details</summary>
                <pre class="small text-secondary activity-log-properties mt-2 mb-0">{{ json_encode($activityLog->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @endif
    </article>
@empty
    <section class="content-card empty-state activity-log-empty-state">
        <span class="empty-state-mark" aria-hidden="true">L</span>
        <h2 class="h5">No activity recorded yet</h2>
        <p class="text-secondary mb-0">Changes made to managed records will appear here.</p>
    </section>
@endforelse

<div class="activity-log-pagination">{{ $activityLogs->links() }}</div>
@endsection
