@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
<div class="page-heading announcement-page-heading">
    <div>
        <p class="eyebrow mb-2">CIDS-QUAMES</p>
        <h1>Announcements</h1>
        <p class="text-secondary mb-0">Updates, requirements, and resources shared by Head QUAMES.</p>
    </div>
    @if ($canManageAnnouncements)
        <a class="btn btn-teal" href="{{ route('announcements.create') }}">Publish announcement</a>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<div class="announcement-list">
@forelse ($announcements as $announcement)
    <article class="content-card announcement-card">
        <div class="section-heading announcement-card-header">
            <div>
                <h2 class="h5 mb-1 announcement-title">{{ $announcement->title }}</h2>
                <p class="text-secondary mb-0 announcement-meta">
                    <span class="announcement-author">{{ $announcement->published_by ? $announcement->publisher->name : 'Head QUAMES' }}</span>
                    <span class="announcement-meta-separator" aria-hidden="true">·</span>
                    <time class="announcement-published-at" datetime="{{ $announcement->published_at->toIso8601String() }}">{{ $announcement->published_at->format('M j, Y g:i A') }}</time>
                    <span class="announcement-meta-separator" aria-hidden="true">·</span>
                    <span class="announcement-audience">{{ $announcement->program ?? 'All programs' }}</span>
                </p>
            </div>
            @can('update', $announcement)
                <div class="d-flex gap-2 announcement-actions">
                    <a class="btn btn-outline-teal btn-sm" href="{{ route('announcements.edit', $announcement) }}">Edit</a>
                    <form class="announcement-delete-form" method="POST" action="{{ route('announcements.destroy', $announcement) }}" onsubmit="return confirm('Delete this announcement?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            @endcan
        </div>
        <div class="announcement-body">{!! nl2br(e($announcement->body)) !!}</div>
        @if ($announcement->attachment_path)
            <a class="btn btn-soft-blue btn-sm announcement-attachment" href="{{ route('announcements.download', $announcement) }}">
                Download {{ $announcement->attachment_name }}
            </a>
        @endif
    </article>
@empty
    <section class="content-card announcement-empty-state">
        <div class="empty-state">
            <span class="empty-state-mark" aria-hidden="true">A</span>
            <h2 class="h5">No announcements yet</h2>
            <p class="text-secondary mb-0">New updates from Head QUAMES will appear here.</p>
        </div>
    </section>
@endforelse
</div>

<div class="mt-3 announcement-pagination">{{ $announcements->links() }}</div>
@endsection
