@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
<div class="page-heading">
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

@forelse ($announcements as $announcement)
    <article class="content-card mb-3">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">{{ $announcement->title }}</h2>
                <p class="text-secondary mb-0">
                    {{ $announcement->published_by ? $announcement->publisher->name : 'Head QUAMES' }}
                    · {{ $announcement->published_at->format('M j, Y g:i A') }}
                    · {{ $announcement->program ?? 'All programs' }}
                </p>
            </div>
            @can('update', $announcement)
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-teal btn-sm" href="{{ route('announcements.edit', $announcement) }}">Edit</a>
                    <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" onsubmit="return confirm('Delete this announcement?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            @endcan
        </div>
        <div class="announcement-body">{!! nl2br(e($announcement->body)) !!}</div>
        @if ($announcement->attachment_path)
            <a class="btn btn-soft-blue btn-sm mt-3" href="{{ route('announcements.download', $announcement) }}">
                Download {{ $announcement->attachment_name }}
            </a>
        @endif
    </article>
@empty
    <section class="content-card">
        <div class="empty-state">
            <span class="empty-state-mark" aria-hidden="true">A</span>
            <h2 class="h5">No announcements yet</h2>
            <p class="text-secondary mb-0">New updates from Head QUAMES will appear here.</p>
        </div>
    </section>
@endforelse

<div class="mt-3">{{ $announcements->links() }}</div>
@endsection
