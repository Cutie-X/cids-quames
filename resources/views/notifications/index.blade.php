@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="page-heading notification-page-heading">
    <div>
        <p class="eyebrow mb-2">Workspace</p>
        <h1>Notifications</h1>
        <p class="text-secondary mb-0 notification-unread-summary">{{ $unreadCount }} unread notification(s).</p>
    </div>
    @if ($unreadCount > 0)
        <form class="notification-read-all-form" method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-outline-teal" type="submit">Mark all as read</button>
        </form>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<section class="content-card notifications-panel">
    @forelse ($notifications as $notification)
        <article class="notification-entry notification-card {{ $notification->read_at ? 'notification-read' : 'notification-unread' }}">
            <div class="notification-card-content">
                <div class="notification-copy">
                    @php($notificationUrl = $notification->data['url'] ?? null)
                    @php($hasLocalNotificationUrl = is_string($notificationUrl) && str_starts_with($notificationUrl, '/') && ! str_starts_with($notificationUrl, '//') && ! str_contains($notificationUrl, '\\') && ! preg_match('/[\x00-\x20\x7f]/', $notificationUrl))
                    @if ($hasLocalNotificationUrl)
                        <form class="notification-open-form" method="POST" action="{{ route('notifications.open', $notification->id) }}">
                            @csrf
                            <h2 class="h6 mb-1 notification-title">
                                <button class="notification-title-link" type="submit">
                                    {{ $notification->data['title'] ?? 'CIDS-QUAMES update' }}
                                </button>
                            </h2>
                        </form>
                    @else
                        <h2 class="h6 mb-1 notification-title">{{ $notification->data['title'] ?? 'CIDS-QUAMES update' }}</h2>
                    @endif
                    <p class="mb-1 notification-message">{{ $notification->data['message'] ?? '' }}</p>
                    <small class="text-secondary notification-timestamp">{{ $notification->created_at->format('M j, Y g:i A') }}</small>
                </div>
            </div>
            <div class="notification-card-controls">
                <span class="notification-state {{ $notification->read_at ? 'notification-state-read' : 'notification-state-unread' }}">
                    {{ $notification->read_at ? 'Read' : 'Unread' }}
                </span>
                @if (! $notification->read_at && ! $hasLocalNotificationUrl)
                    <form class="notification-read-action" method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="btn btn-outline-teal btn-sm" type="submit">Mark as read</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="empty-state notification-empty-state">
            <span class="empty-state-mark" aria-hidden="true">N</span>
            <h2 class="h5">You are all caught up</h2>
            <p class="text-secondary mb-0">Announcements and submission updates will appear here.</p>
        </div>
    @endforelse
    <div class="mt-3 notification-pagination">{{ $notifications->links() }}</div>
</section>
@endsection
