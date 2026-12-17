@extends('layouts.app')

@section('title', 'ISO References')

@section('content')
<div class="page-heading iso-reference-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES</p>
        <h1>ISO document references</h1>
        <p class="text-secondary mb-0">Manage the approved ISO revisions available for submissions.</p>
    </div>
    <a class="btn btn-teal" href="{{ route('iso-references.create') }}">Add reference</a>
</div>

<div class="resource-tabs iso-reference-tabs mb-4" aria-label="ISO reference views">
    <a class="btn {{ $isTrash ? 'btn-soft-blue' : 'btn-teal' }}" href="{{ route('iso-references.index') }}">Active references</a>
    <a class="btn {{ $isTrash ? 'btn-teal' : 'btn-soft-blue' }}" href="{{ route('iso-references.index', ['trash' => 1]) }}">Trash</a>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<section class="content-card iso-reference-panel">
    <div class="table-responsive iso-reference-table-scroll">
        <table class="table align-middle iso-reference-table mb-0">
            <thead>
                <tr>
                    <th scope="col">Document code</th>
                    <th scope="col">Title</th>
                    <th scope="col">Latest revision</th>
                    <th scope="col">Effective date</th>
                    <th scope="col">Revisions</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($references as $reference)
                    <tr>
                        <td class="iso-reference-code-cell"><strong class="iso-reference-code">{{ $reference->document_code }}</strong></td>
                        <td class="iso-reference-title">{{ $reference->title }}</td>
                        <td><span class="iso-revision-value">{{ $reference->latest_revision }}</span></td>
                        <td class="iso-reference-effective-date">{{ $reference->effective_date->format('M j, Y') }}</td>
                        <td><span class="iso-revision-count">{{ $reference->revisions_count }}</span></td>
                        <td>
                            <span class="status-pill iso-reference-status {{ $reference->is_active ? 'iso-reference-status-active status-approved' : 'iso-reference-status-inactive status-rejected' }}">
                                {{ $reference->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end iso-reference-action-cell">
                            <div class="iso-reference-actions">
                                @if ($isTrash)
                                    <form class="d-inline" method="POST" action="{{ route('iso-references.restore', $reference->id) }}">
                                        @csrf
                                        <button class="btn btn-outline-teal btn-sm" type="submit">Restore</button>
                                    </form>
                                @else
                                    <a class="btn btn-outline-teal btn-sm" href="{{ route('iso-references.edit', $reference) }}">Edit</a>
                                    <form class="d-inline" method="POST" action="{{ route('iso-references.destroy', $reference) }}" onsubmit="return confirm('Move this ISO reference to trash?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Move to Trash</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="iso-reference-empty-state py-5 text-center text-secondary">{{ $isTrash ? 'Trash is empty.' : 'No ISO references have been registered.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
