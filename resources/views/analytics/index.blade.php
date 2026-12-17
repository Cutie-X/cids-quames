@extends('layouts.app')

@section('title', 'Analytics')

@section('content')
<div class="page-heading analytics-page-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES / Reporting</p>
        <h1>Analytics &amp; compliance summary</h1>
        <p class="text-secondary mb-0">Live submission and deadline metrics from the current records.</p>
    </div>
    <div class="d-flex gap-2 analytics-heading-actions">
        <a class="btn btn-outline-teal" href="{{ route('analytics.export') }}">Export CSV report</a>
        <a class="btn btn-soft-blue" href="{{ route('dashboard') }}">Back to overview</a>
    </div>
</div>

<section class="dashboard-summary analytics-summary mb-4" aria-label="Compliance summary">
    <article class="metric-card analytics-metric-card">
        <span class="metric-card-label">Total submissions</span>
        <strong>{{ $metrics['total_submissions'] }}</strong>
        <small>Active records</small>
    </article>
    <article class="metric-card analytics-metric-card">
        <span class="metric-card-label">Pending review</span>
        <strong>{{ $metrics['pending_review'] }}</strong>
        <small>Submitted or under review</small>
    </article>
    <article class="metric-card metric-card-blue analytics-metric-card">
        <span class="metric-card-label">Recommended</span>
        <strong>{{ $metrics['recommended'] }}</strong>
        <small>Awaiting final decision</small>
    </article>
    <article class="metric-card analytics-metric-card">
        <span class="metric-card-label">Approved</span>
        <strong>{{ $metrics['approved'] }}</strong>
        <small>Final decisions</small>
    </article>
    <article class="metric-card metric-card-correction analytics-metric-card">
        <span class="metric-card-label">Needs correction</span>
        <strong>{{ $metrics['needs_correction'] }}</strong>
        <small>Returned to faculty</small>
    </article>
    <article class="metric-card metric-card-blue metric-card-deadlines analytics-metric-card">
        <span class="metric-card-label">Overdue / upcoming deadlines</span>
        <strong>{{ $metrics['deadlines']['overdue'] }} / {{ $metrics['deadlines']['upcoming'] }}</strong>
        <small>Overdue / upcoming · {{ $metrics['deadlines']['today'] }} due today</small>
    </article>
</section>

<section class="analytics-breakdowns mb-4">
    <article class="content-card analytics-chart-card">
        <div class="section-heading analytics-chart-heading">
            <div>
                <h2 class="h5 mb-1">Submissions by document type</h2>
                <p class="text-secondary mb-0">Counts include active submissions and retained historical requirement links.</p>
            </div>
        </div>
        @if ($documentTypeBreakdown->isEmpty())
            <p class="text-secondary mb-0">No submissions to report yet.</p>
        @else
            <div class="analytics-bar-list">
                @foreach ($documentTypeBreakdown as $row)
                    <div class="analytics-bar-row">
                        <span class="analytics-bar-label">{{ $row['label'] }}</span>
                        <div class="analytics-bar-track" role="img" aria-label="{{ $row['label'] }}: {{ $row['total'] }} submissions">
                            <div class="analytics-bar-fill" style="width: {{ $row['percentage'] }}%"></div>
                        </div>
                        <strong class="analytics-bar-value">{{ $row['total'] }}</strong>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    <article class="content-card analytics-chart-card">
        <div class="section-heading analytics-chart-heading">
            <div>
                <h2 class="h5 mb-1">Submissions by status</h2>
                <p class="text-secondary mb-0">Legacy and current recommendation statuses are combined.</p>
            </div>
        </div>
        <div class="analytics-bar-list">
            @foreach ($statusBreakdown as $row)
                <div class="analytics-bar-row">
                    <span class="analytics-bar-label">{{ $row['label'] }}</span>
                    <div class="analytics-bar-track" role="img" aria-label="{{ $row['label'] }}: {{ $row['total'] }} submissions">
                        <div class="analytics-bar-fill" style="width: {{ $row['percentage'] }}%"></div>
                    </div>
                    <strong class="analytics-bar-value">{{ $row['total'] }}</strong>
                </div>
            @endforeach
        </div>
    </article>
</section>

<section class="content-card analytics-program-card">
    <div class="section-heading analytics-chart-heading">
        <div>
            <h2 class="h5 mb-1">Submissions by program</h2>
            <p class="text-secondary mb-0">Distribution across faculty programs.</p>
        </div>
    </div>
    @if ($programBreakdown->isEmpty())
        <p class="text-secondary mb-0">No submissions to report yet.</p>
    @else
        <div class="table-responsive analytics-program-table-scroll">
            <table class="table align-middle analytics-program-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Program</th>
                        <th scope="col">Submissions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($programBreakdown as $row)
                        <tr>
                            <td><strong>{{ $row->label }}</strong></td>
                            <td>{{ $row->total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
