@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow mb-2">Workspace</p>
        <h1>Notifications</h1>
        <p class="text-secondary mb-0">{{ $unreadCount }} unread notification(s).</p>
    </div>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-outline-teal" type="submit">Mark all as read</button>
        </form>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<section class="content-card">
    @forelse ($notifications as $notification)
        <article class="notification-entry {{ $notification->read_at ? '' : 'notification-unread' }}">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                    @php($notificationUrl = $notification->data['url'] ?? null)
                    @php($hasLocalNotificationUrl = is_string($notificationUrl) && str_starts_with($notificationUrl, '/') && ! str_starts_with($notificationUrl, '//') && ! str_contains($notificationUrl, '\\') && ! preg_match('/[\x00-\x20\x7f]/', $notificationUrl))
                    @if ($hasLocalNotificationUrl)
                        <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                            @csrf
                            <h2 class="h6 mb-1">
                                <button class="notification-title-link" type="submit">
                                    {{ $notification->data['title'] ?? 'CIDS-QUAMES update' }}
                                </button>
                            </h2>
                        </form>
                    @else
                        <h2 class="h6 mb-1">{{ $notification->data['title'] ?? 'CIDS-QUAMES update' }}</h2>
                    @endif
                    <p class="mb-1">{{ $notification->data['message'] ?? '' }}</p>
                    <small class="text-secondary">{{ $notification->created_at->format('M j, Y g:i A') }}</small>
                </div>
                <span class="notification-state {{ $notification->read_at ? 'notification-state-read' : 'notification-state-unread' }}">
                    {{ $notification->read_at ? 'Read' : 'Unread' }}
                </span>
                @if (! $notification->read_at && ! $hasLocalNotificationUrl)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button class="btn btn-outline-teal btn-sm" type="submit">Mark as read</button>
                        </form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty-state">
            <span class="empty-state-mark" aria-hidden="true">N</span>
            <h2 class="h5">You are all caught up</h2>
            <p class="text-secondary mb-0">Announcements and submission updates will appear here.</p>
        </div>
    @endforelse
    <div class="mt-3">{{ $notifications->links() }}</div>
</section>
@endsection
