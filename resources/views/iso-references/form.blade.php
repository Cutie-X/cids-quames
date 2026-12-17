@extends('layouts.app')

@section('title', $reference->exists ? 'Edit ISO reference' : 'Add ISO reference')

@section('content')
<div class="page-heading iso-reference-form-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES / ISO References</p>
        <h1>{{ $reference->exists ? 'Edit ISO reference' : 'Add ISO reference' }}</h1>
        <p class="text-secondary mb-0">Selected revisions are captured on every document submission.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('iso-references.index') }}">Back to references</a>
</div>

<section class="content-card profile-card iso-reference-form-card">
    <form class="iso-reference-form" method="POST" action="{{ $reference->exists ? route('iso-references.update', $reference) : route('iso-references.store') }}">
        @csrf
        @if ($reference->exists)
            @method('PUT')
        @endif
        <fieldset class="iso-reference-form-section">
            <legend class="iso-reference-form-section-title">Reference identity</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="document_code" class="form-label">Document code</label>
                    <input id="document_code" name="document_code" type="text" value="{{ old('document_code', $reference->document_code) }}" class="form-control @error('document_code') is-invalid @enderror" required>
                    @error('document_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="title" class="form-label">Title</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $reference->title) }}" class="form-control @error('title') is-invalid @enderror" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="iso-reference-form-section">
            <legend class="iso-reference-form-section-title">Current revision</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="latest_revision" class="form-label">Latest approved revision</label>
                    <input id="latest_revision" name="latest_revision" type="text" value="{{ old('latest_revision', $reference->latest_revision) }}" class="form-control @error('latest_revision') is-invalid @enderror" required>
                    @error('latest_revision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="effective_date" class="form-label">Effective date</label>
                    <input id="effective_date" name="effective_date" type="date" value="{{ old('effective_date', $reference->effective_date?->format('Y-m-d')) }}" class="form-control iso-reference-date-input @error('effective_date') is-invalid @enderror" required>
                    @error('effective_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="iso-reference-form-section">
            <legend class="iso-reference-form-section-title">Availability</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="is_active" class="form-label">Reference status</label>
                    <select id="is_active" name="is_active" class="form-select iso-reference-status-select @error('is_active') is-invalid @enderror" required>
                        <option value="1" @selected((string) old('is_active', (int) $reference->is_active) === '1')>Active</option>
                        <option value="0" @selected((string) old('is_active', (int) $reference->is_active) === '0')>Inactive</option>
                    </select>
                    @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>
        <div class="profile-actions iso-reference-form-actions">
            <button type="submit" class="btn btn-teal">{{ $reference->exists ? 'Save reference' : 'Register reference' }}</button>
        </div>
    </form>
    @if ($reference->exists)
        <div class="profile-actions iso-reference-delete-actions">
            <form method="POST" action="{{ route('iso-references.destroy', $reference) }}" onsubmit="return confirm('Move this ISO reference to trash?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Move to Trash</button>
            </form>
        </div>
    @endif
</section>
@if ($reference->exists && $reference->revisions->isNotEmpty())
    <section class="content-card iso-revision-history-card mt-4">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Revision history</h2>
                <p class="text-secondary mb-0">Registered ISO revisions remain available for historical verification.</p>
            </div>
        </div>
        <div class="table-responsive iso-revision-history-scroll">
            <table class="table align-middle iso-revision-history-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Document code</th>
                        <th scope="col">Title</th>
                        <th scope="col">Revision</th>
                        <th scope="col">Effective date</th>
                        <th scope="col">Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reference->revisions as $revision)
                        <tr>
                            <td><strong class="iso-reference-code">{{ $revision->document_code }}</strong></td>
                            <td>{{ $revision->title }}</td>
                            <td><span class="iso-revision-value">{{ $revision->revision }}</span></td>
                            <td class="iso-reference-effective-date">{{ $revision->effective_date->format('M j, Y') }}</td>
                            <td>{{ $revision->created_at->format('M j, Y g:i A') }}{{ $revision->recorder ? ' · '.$revision->recorder->name : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
