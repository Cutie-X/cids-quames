@extends('layouts.app')

@section('title', $submission->exists ? 'Edit submission' : 'New submission')

@section('content')
<div class="page-heading submission-page-heading">
    <div>
        <p class="eyebrow mb-2">Faculty workspace / Submissions</p>
        <h1>{{ $submission->exists ? 'Update submission' : 'Submit a document' }}</h1>
        <p class="text-secondary mb-0">Upload a PDF and choose the ISO revision used to prepare the document.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('submissions.index') }}">Back to submissions</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>We could not submit the document.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="content-card profile-card submission-form-card">
    <form class="submission-form" method="POST" enctype="multipart/form-data" action="{{ $submission->exists ? route('submissions.update', $submission) : route('submissions.store') }}">
        @csrf
        @if ($submission->exists)
            @method('PUT')
        @endif
        <fieldset class="submission-form-section">
            <legend class="submission-form-section-title">Required deliverable</legend>
            <div class="row g-3">
                <div class="col-12">
                    <label for="document_requirement_id" class="form-label">Document requirement</label>
                    <select id="document_requirement_id" name="document_requirement_id" class="form-select @error('document_requirement_id') is-invalid @enderror" required>
                        <option value="">Select a requirement</option>
                        @foreach ($requirements as $requirement)
                            <option value="{{ $requirement->id }}" @selected((string) old('document_requirement_id', $submission->document_requirement_id ?: ($selectedRequirementId ?: $requirements->first()?->id)) === (string) $requirement->id)>
                                {{ $requirement->title }} · {{ $requirement->program ?? 'All programs' }} · {{ $requirement->due_date?->format('M j, Y') ?? 'No deadline set' }} · {{ $requirement->deadlineStatus() }}
                            </option>
                        @endforeach
                    </select>
                    @error('document_requirement_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="submission-form-section">
            <legend class="submission-form-section-title">ISO reference</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="iso_document_reference_id" class="form-label">ISO document reference</label>
                    <select id="iso_document_reference_id" name="iso_document_reference_id" class="form-select @error('iso_document_reference_id') is-invalid @enderror" required>
                        <option value="">Select an ISO reference</option>
                        @foreach ($isoReferences as $reference)
                            <option value="{{ $reference->id }}" data-latest-revision="{{ $reference->latest_revision }}" @selected((string) old('iso_document_reference_id', $submission->iso_document_reference_id ?: $isoReferences->first()?->id) === (string) $reference->id)>
                                {{ $reference->document_code }} — {{ $reference->title }} (latest: {{ $reference->latest_revision }})
                            </option>
                        @endforeach
                    </select>
                    @error('iso_document_reference_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="selected_iso_revision" class="form-label">Revision used</label>
                    @php
                        $selectedIsoReference = $isoReferences->firstWhere('id', (int) old('iso_document_reference_id', $submission->iso_document_reference_id ?: $isoReferences->first()?->id));
                    @endphp
                    <input id="selected_iso_revision" name="selected_iso_revision" type="text" value="{{ old('selected_iso_revision', $submission->selected_iso_revision ?: $selectedIsoReference?->latest_revision) }}" class="form-control @error('selected_iso_revision') is-invalid @enderror" data-revision-input required>
                    <div class="form-text">The revision automatically follows the selected ISO reference. The submitted revision is checked against its latest revision.</div>
                    @error('selected_iso_revision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="submission-form-section">
            <legend class="submission-form-section-title">PDF document</legend>
            <div class="row g-3">
                <div class="col-12">
                    <label for="file" class="form-label">Choose a PDF</label>
                    <input id="file" name="file" type="file" accept="application/pdf,.pdf" class="form-control submission-file-input @error('file') is-invalid @enderror" @required(! $submission->exists)>
                    <div class="form-text">PDF only, maximum 10 MB per PHP upload settings. Files are stored privately and accessible only to authorized users.</div>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($submission->exists)
                        <div class="small submission-current-file">Current file: {{ $submission->original_filename }}. Leave blank to keep it.</div>
                    @endif
                </div>
            </div>
        </fieldset>
        <div class="profile-actions submission-form-actions">
            <button type="submit" class="btn btn-teal">{{ $submission->exists ? 'Resubmit document' : 'Submit document' }}</button>
        </div>
    </form>
    @if ($submission->exists && auth()->user()->can('delete', $submission))
        <div class="profile-actions pt-0 mt-3 border-0">
            <form method="POST" action="{{ route('submissions.destroy', $submission) }}" onsubmit="return confirm('Move this submission to trash?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Move to Trash</button>
            </form>
        </div>
    @endif
</section>
@endsection
