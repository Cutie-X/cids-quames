@extends('layouts.app')

@section('title', 'Approved document repository')

@section('content')
<div class="page-heading repository-page-heading">
    <div>
        <p class="eyebrow mb-2">CIDS-QUAMES</p>
        <h1>Approved document repository</h1>
        <p class="text-secondary mb-0">Search and retrieve documents approved by Head QUAMES.</p>
    </div>
</div>

<section class="content-card repository-panel">
    <form method="GET" action="{{ route('repository.index') }}" class="submission-filter repository-search-form mb-4">
        <div class="flex-grow-1 repository-search-field">
            <label for="q" class="form-label">Search approved documents</label>
            <input id="q" name="q" type="search" value="{{ $search }}" maxlength="255" class="form-control @error('q') is-invalid @enderror" placeholder="Faculty, program, requirement, period, or ISO code">
            @error('q')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-outline-teal repository-search-button">Search</button>
    </form>

    @if ($submissions->isEmpty())
        <div class="empty-state repository-empty-state">
            <span class="empty-state-mark" aria-hidden="true">R</span>
            <h2 class="h5">No approved documents found</h2>
            <p class="text-secondary mb-0">Approved submissions will appear here and can be retrieved by authorized users.</p>
        </div>
    @else
        <div class="table-responsive repository-table-scroll">
            <table class="table align-middle repository-table mb-0">
                <thead>
                    <tr>
                        @if (auth()->user()->role !== \App\Models\User::ROLE_FACULTY)
                            <th scope="col">Faculty</th>
                        @endif
                        <th scope="col">Requirement</th>
                        <th scope="col">Approved</th>
                        <th scope="col">Timeliness</th>
                        <th scope="col">Document</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($submissions as $submission)
                        <tr>
                            @if (auth()->user()->role !== \App\Models\User::ROLE_FACULTY)
                                <td class="repository-faculty-cell"><strong>{{ $submission->faculty->name }}</strong><div class="text-secondary small">{{ $submission->faculty->program }}</div></td>
                            @endif
                            <td class="repository-requirement-cell">
                                <strong class="repository-requirement-title">{{ $submission->requirement->title }}</strong>
                                <div class="text-secondary small repository-requirement-meta">{{ $submission->requirement->document_type }} · {{ $submission->requirement->academic_period }} · {{ $submission->isoDocumentReference->document_code }}</div>
                            </td>
                            <td class="repository-approved-date">{{ $submission->approved_at?->format('M j, Y') }}</td>
                            <td><span class="repository-timeliness">{{ $submission->timeliness_classification ?? 'Not classified' }}</span></td>
                            <td class="repository-filename">{{ $submission->original_filename }}</td>
                            <td class="text-end repository-action-cell">
                                <div class="repository-actions">
                                    <a class="btn btn-outline-teal btn-sm" href="{{ route('submissions.download', $submission) }}">Download</a>
                                    <a class="btn btn-soft-blue btn-sm" href="{{ route('submissions.show', $submission) }}">History</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 repository-pagination">{{ $submissions->links() }}</div>
    @endif
</section>
@endsection
