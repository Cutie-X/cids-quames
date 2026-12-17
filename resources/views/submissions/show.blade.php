@extends('layouts.app')

@section('title', 'Submission details')

@section('content')
@php
    $initialAnnotations = old('annotations', $reviewAnnotations);

    if (is_string($initialAnnotations)) {
        $decodedAnnotations = json_decode($initialAnnotations, true);
        $initialAnnotations = is_array($decodedAnnotations) ? $decodedAnnotations : $reviewAnnotations;
    }

    $initialAnnotationsJson = json_encode($initialAnnotations);
@endphp

<div class="page-heading submission-page-heading">
    <div>
        <p class="eyebrow mb-2">Submission #{{ $submission->id }}</p>
        <h1>{{ $submission->requirement->title }}</h1>
        <p class="text-secondary mb-0">{{ $submission->requirement->academic_period }} · {{ $submission->requirement->program ?? 'All programs' }}</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('submissions.index') }}">Back to submissions</a>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Please correct the following before saving:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="content-card submission-overview-card mb-4">
    <div class="section-heading">
        <h2 class="h5 mb-0">Submission overview</h2>
        <span class="status-pill status-{{ str_replace('_', '-', $submission->status) }}">{{ str_replace('_', ' ', ucfirst($submission->status)) }}</span>
    </div>
    <div class="detail-grid submission-detail-grid">
        <div><span>Faculty</span><strong>{{ $submission->faculty->name }} · {{ $submission->faculty->program }}</strong></div>
        <div><span>Document</span><strong>{{ $submission->original_filename }}</strong><a href="{{ route('submissions.download', $submission) }}">Download PDF</a></div>
        <div><span>ISO reference</span><strong>{{ $submission->isoDocumentReference->document_code }} · revision {{ $submission->selected_iso_revision }}</strong><small class="iso-status {{ $submission->iso_validation_status === \App\Models\DocumentSubmission::ISO_VALIDATED ? 'iso-valid' : 'iso-mismatch' }}">{{ $submission->iso_validation_status }} (latest {{ $submission->isoDocumentReference->latest_revision }})</small></div>
        <div><span>Due date</span><strong>{{ $submission->requirement->due_date?->format('M j, Y') ?? 'No deadline set' }}</strong><small class="deadline-status {{ $submission->deadlineStatusClass() }}">{{ $submission->deadlineStatus() }}</small></div>
        <div><span>Timeliness classification</span><strong>{{ $submission->timeliness_classification ?? 'Pending final approval' }}</strong></div>
        <div><span>Correction frequency</span><strong>{{ $submission->correction_count }}</strong></div>
        <div><span>Initial submission</span><strong>{{ $submission->initial_submitted_at->format('M j, Y g:i A') }}</strong></div>
        <div><span>Last submitted</span><strong>{{ $submission->last_submitted_at->format('M j, Y g:i A') }}</strong></div>
        @if ($submission->approved_at)
            <div><span>Approved at</span><strong>{{ $submission->approved_at->format('M j, Y g:i A') }}</strong></div>
        @endif
    </div>
    @if ($submission->assistant_remarks)
        <div class="review-note"><span>Assistant remarks</span><p>{{ $submission->assistant_remarks }}</p><small>{{ $submission->assistantReviewer?->name }}</small></div>
    @endif
    @if ($submission->head_remarks)
        <div class="review-note"><span>Head QUAMES remarks</span><p>{{ $submission->head_remarks }}</p><small>{{ $submission->headReviewer?->name }}</small></div>
    @endif

    @if ($canEdit || $canDelete)
        <div class="profile-actions">
            @if ($canDelete)
                <form method="POST" action="{{ route('submissions.destroy', $submission) }}" onsubmit="return confirm('Move this submission to trash?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Move to Trash</button>
                </form>
            @endif
            @if ($canEdit)
                <a class="btn btn-teal" href="{{ route('submissions.edit', $submission) }}">Edit / resubmit</a>
            @endif
        </div>
    @endif
</section>

<section class="content-card submission-pdf-card mb-4">
    <div class="section-heading">
        <div>
            <h2 class="h5 mb-1">Submitted PDF and correction marks</h2>
            <p class="text-secondary mb-0">Review the submitted document page by page. Marks are saved separately; the original PDF is never changed.</p>
        </div>
        <a class="btn btn-outline-teal btn-sm" href="{{ route('submissions.download', $submission) }}">Download original PDF</a>
    </div>

    <div
        class="submission-pdf-review"
        data-submission-pdf-review
        data-pdf-url="{{ route('submissions.preview', $submission) }}"
        data-editable="{{ $canAssistantReview ? 'true' : 'false' }}"
        data-initial-annotations="{{ $initialAnnotationsJson }}"
    >
        @if ($canAssistantReview)
            <div class="submission-annotation-toolbar" aria-label="PDF annotation tools">
                <div class="btn-group" role="group" aria-label="Choose annotation tool">
                    <button class="btn btn-outline-teal active" type="button" data-annotation-tool="pen" aria-pressed="true">Brush</button>
                    <button class="btn btn-outline-teal" type="button" data-annotation-tool="circle" aria-pressed="false">Circle</button>
                    <button class="btn btn-outline-teal" type="button" data-annotation-tool="note" aria-pressed="false">Comment marker</button>
                </div>
                <label class="submission-annotation-color">
                    <span>Mark color</span>
                    <select class="form-select form-select-sm" data-annotation-color>
                        <option value="#dc2626">Red</option>
                        <option value="#2563eb">Blue</option>
                        <option value="#16a34a">Green</option>
                        <option value="#9333ea">Purple</option>
                    </select>
                </label>
                <button class="btn btn-outline-danger btn-sm" type="button" data-clear-annotations>Clear all marks</button>
            </div>
            <p class="small text-secondary mt-2 mb-3">Draw on a page, then add a correction detail to that mark below before saving your review.</p>
        @else
            <p class="small text-secondary mb-3">The Assistant's marks and correction details appear here when available.</p>
        @endif

        <div class="submission-pdf-navigation">
            <div class="submission-pdf-page-controls" role="group" aria-label="PDF page navigation">
                <button class="btn btn-outline-teal btn-sm" type="button" data-previous-page disabled>Previous page</button>
                <span>Page <strong data-current-page>—</strong> of <strong data-total-pages>—</strong></span>
                <button class="btn btn-outline-teal btn-sm" type="button" data-next-page disabled>Next page</button>
            </div>
            <div class="submission-pdf-zoom-controls" role="group" aria-label="PDF zoom controls">
                <button class="btn btn-outline-teal btn-sm" type="button" data-pdf-zoom-out aria-label="Zoom out" disabled>−</button>
                <span class="submission-pdf-zoom-level" data-pdf-zoom-level aria-live="polite">Fit page</span>
                <button class="btn btn-outline-teal btn-sm" type="button" data-pdf-zoom-in aria-label="Zoom in">+</button>
                <button class="btn btn-outline-teal btn-sm" type="button" data-pdf-fit-page aria-pressed="true">Fit page</button>
            </div>
        </div>
        <div class="submission-pdf-message" data-pdf-message role="status">Loading submitted PDF…</div>
        <div class="submission-pdf-page-container" data-pdf-page-container></div>
        <div class="submission-annotation-list" data-annotation-list aria-live="polite"></div>
        @if ($canAssistantReview)
            <input
                type="hidden"
                name="annotations"
                value="{{ $initialAnnotationsJson }}"
                form="assistant-review-form"
                data-annotations-input
            >
        @endif
    </div>
</section>

<section class="content-card submission-history-card mb-4">
    <div class="section-heading">
        <div>
            <h2 class="h5 mb-1">Faculty return and revision history</h2>
            <p class="text-secondary mb-0">Correction requests and resubmissions are retained as a review trail.</p>
        </div>
    </div>
    @if ($submission->histories->isEmpty())
        <p class="text-secondary mb-0">No review or revision entries have been recorded yet.</p>
    @else
        <div class="review-history">
            @foreach ($submission->histories as $history)
                <article class="review-history-entry">
                    <div class="review-history-marker" aria-hidden="true">
                        {{ match ($history->action) {
                            \App\Models\DocumentSubmissionHistory::ACTION_RESUBMITTED => 'R',
                            \App\Models\DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED => 'T',
                            default => 'C',
                        } }}
                    </div>
                    <div class="flex-grow-1 review-history-content">
                        <div class="d-flex justify-content-between gap-3">
                            <strong class="review-history-title">
                                @if ($history->action === \App\Models\DocumentSubmissionHistory::ACTION_RETURNED_FOR_CORRECTION)
                                    Returned for correction
                                @elseif ($history->action === \App\Models\DocumentSubmissionHistory::ACTION_RESUBMITTED)
                                    Faculty resubmission
                                @elseif ($history->action === \App\Models\DocumentSubmissionHistory::ACTION_HEAD_REVIEW)
                                    Head QUAMES final review
                                @elseif ($history->action === \App\Models\DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED)
                                    Deadline and timeliness recalculated
                                @else
                                    Assistant QUAMES review
                                @endif
                            </strong>
                            <small class="text-secondary review-history-date">{{ $history->created_at->format('M j, Y g:i A') }}</small>
                        </div>
                        <p class="review-history-meta mb-1">
                            <span class="review-history-status">{{ str_replace('_', ' ', ucfirst($history->status ?? 'Recorded')) }}</span>
                            <span>Correction count {{ $history->correction_count }}</span>
                        </p>
                        @if ($history->action === \App\Models\DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED)
                            <p class="text-secondary mb-1">
                                Deadline: {{ $history->previous_due_date?->format('M j, Y') ?? 'No deadline' }}
                                → {{ $history->new_due_date?->format('M j, Y') ?? 'No deadline' }}.
                                Timeliness: {{ $history->previous_timeliness_classification ?? 'Unclassified' }}
                                → {{ $history->new_timeliness_classification ?? 'Unclassified' }}.
                            </p>
                        @endif
                        @if ($history->remarks)
                            <div class="review-history-remarks mb-1">
                                <small class="d-block text-secondary mb-1">
                                    {{ match ($history->action) {
                                        \App\Models\DocumentSubmissionHistory::ACTION_RESUBMITTED => 'Correction remarks addressed',
                                        \App\Models\DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED => 'Deadline change reason',
                                        default => 'Correction remarks',
                                    } }}
                                </small>
                                {{ $history->remarks }}
                            </div>
                        @endif
                        @if ($history->annotations)
                            <ol class="submission-annotation-history mb-2">
                                @foreach ($history->annotations as $annotation)
                                    <li>
                                        <strong>Page {{ $annotation['page'] }}:</strong>
                                        {{ $annotation['note'] }}
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        @if ($history->original_filename)
                            <small class="text-secondary">{{ $history->original_filename }}</small>
                        @endif
                        @if ($history->file_path)
                            <a class="btn btn-outline-teal btn-sm mt-2" href="{{ route('submissions.history.download', [$submission, $history->id]) }}">Download this version</a>
                        @endif
                        @if ($history->actor)
                            <small class="text-secondary d-block">{{ $history->actor->name }} · {{ $history->actor->roleLabel() }}</small>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

@if ($canAssistantReview)
    <section class="content-card review-form-card assistant-review-card mb-4">
        <h2 class="h5 mb-3">Assistant review</h2>
        <form id="assistant-review-form" method="POST" action="{{ route('submissions.assistant-review', $submission) }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="assistant-status" class="form-label">Review outcome</label>
                    <select id="assistant-status" name="status" class="form-select" required>
                        @foreach (\App\Models\DocumentSubmission::ASSISTANT_STATUSES as $status)
                            <option value="{{ $status }}">{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="iso-validation-status" class="form-label">ISO code / revision verification</label>
                    <select id="iso-validation-status" name="iso_validation_status" class="form-select" required>
                        @foreach (\App\Models\DocumentSubmission::ISO_VALIDATION_STATUSES as $validationStatus)
                            <option value="{{ $validationStatus }}" @selected($submission->iso_validation_status === $validationStatus)>{{ $validationStatus }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="assistant-remarks" class="form-label">Assistant remarks</label>
                    <textarea id="assistant-remarks" name="assistant_remarks" rows="3" class="form-control">{{ old('assistant_remarks', $submission->assistant_remarks) }}</textarea>
                </div>
            </div>
            <div class="profile-actions">
                <button type="submit" class="btn btn-teal">Save assistant review</button>
            </div>
        </form>
    </section>
@endif

@if ($canHeadReview)
    <section class="content-card review-form-card head-review-card">
        <h2 class="h5 mb-3">Head QUAMES final review</h2>
        <form method="POST" action="{{ route('submissions.head-review', $submission) }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="head-status" class="form-label">Final decision</label>
                    <select id="head-status" name="status" class="form-select" required>
                        @foreach (\App\Models\DocumentSubmission::HEAD_REVIEW_STATUSES as $status)
                            <option value="{{ $status }}">{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="head-remarks" class="form-label">Head QUAMES remarks</label>
                    <textarea id="head-remarks" name="head_remarks" rows="3" class="form-control">{{ old('head_remarks', $submission->head_remarks) }}</textarea>
                </div>
            </div>
            <div class="profile-actions">
                <button type="submit" class="btn btn-teal">Record final decision</button>
            </div>
        </form>
    </section>
@endif
@endsection
