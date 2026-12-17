<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | CIDS-QUAMES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="app-page">
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>
    <aside class="app-sidebar" id="sidebar" aria-label="Main navigation">
        <a class="sidebar-brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">Q</span>
            <span class="sidebar-brand-copy">
                <span class="brand-word">CIDS-QUAMES</span>
                <span class="brand-caption">Compliance workspace</span>
            </span>
        </a>
        <div class="sidebar-section-label">Workspace</div>
        <nav class="sidebar-nav" aria-label="Workspace">
            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect></svg>
                </span>
                <span class="nav-text">Overview</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('submissions.*') ? 'active' : '' }}" href="{{ route('submissions.index') }}" aria-current="{{ request()->routeIs('submissions.*') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3.75h7.5L19 8.25V20a1.25 1.25 0 0 1-1.25 1.25h-9.5A1.25 1.25 0 0 1 7 20V3.75Z"></path><path d="M14.5 3.75v4.5H19M10 13h6M10 16.5h6"></path></svg>
                </span>
                <span class="nav-text">Submissions</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('requirements.*') ? 'active' : '' }}" href="{{ route('requirements.index') }}" aria-current="{{ request()->routeIs('requirements.*') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15.5" rx="2"></rect><path d="M8 3.5v3M16 3.5v3M3.5 9.5h17M8 14l2.2 2.2L16 11"></path></svg>
                </span>
                <span class="nav-text">Requirements &amp; Deadlines</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}" href="{{ route('announcements.index') }}" aria-current="{{ request()->routeIs('announcements.*') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14V9a1.5 1.5 0 0 1 1.5-1.5H9l8-4v16l-8-4H5.5A1.5 1.5 0 0 1 4 14Z"></path><path d="m8 15.5 1.5 5h3l-2-5.8M20 9l2-1M20 14l2 1"></path></svg>
                </span>
                <span class="nav-text">Announcements</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('repository.*') ? 'active' : '' }}" href="{{ route('repository.index') }}" aria-current="{{ request()->routeIs('repository.*') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 7.5h7l2 2h8v9.75a1.25 1.25 0 0 1-1.25 1.25h-14.5a1.25 1.25 0 0 1-1.25-1.25V7.5Z"></path><path d="M3.5 7.5V5.75A1.25 1.25 0 0 1 4.75 4.5h5.5l2 2h5.5"></path></svg>
                </span>
                <span class="nav-text">Approved repository</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}" aria-current="{{ request()->routeIs('profile.*') ? 'page' : 'false' }}">
                <span class="nav-icon-wrap" aria-hidden="true">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.25"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg>
                </span>
                <span class="nav-text">Profile</span>
            </a>
        </nav>

        @if (auth()->user()->role === \App\Models\User::ROLE_HEAD_QUAMES)
            <div class="sidebar-section-label mt-4">Head QUAMES</div>
            <nav class="sidebar-nav" aria-label="Head QUAMES administration">
                <a class="sidebar-link {{ request()->routeIs('faculty.*') ? 'active' : '' }}" href="{{ route('faculty.index') }}" aria-current="{{ request()->routeIs('faculty.*') ? 'page' : 'false' }}">
                    <span class="nav-icon-wrap" aria-hidden="true">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.75"></path></svg>
                    </span>
                    <span class="nav-text">User accounts</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('iso-references.*') ? 'active' : '' }}" href="{{ route('iso-references.index') }}" aria-current="{{ request()->routeIs('iso-references.*') ? 'page' : 'false' }}">
                    <span class="nav-icon-wrap" aria-hidden="true">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4.5h14v15H5a2 2 0 0 1-2-2v-11a2 2 0 0 1 2-2Z"></path><path d="M7.5 8h8M7.5 11.5h8M7.5 15h5"></path></svg>
                    </span>
                    <span class="nav-text">ISO References</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('analytics') ? 'active' : '' }}" href="{{ route('analytics') }}" aria-current="{{ request()->routeIs('analytics') ? 'page' : 'false' }}">
                    <span class="nav-icon-wrap" aria-hidden="true">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V11M10 20V5M16 20v-7M22 20H2"></path></svg>
                    </span>
                    <span class="nav-text">Analytics</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}" aria-current="{{ request()->routeIs('activity-logs.*') ? 'page' : 'false' }}">
                    <span class="nav-icon-wrap" aria-hidden="true">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 7v5l3.25 2M4.5 5.5 3 4"></path></svg>
                    </span>
                    <span class="nav-text">System activity</span>
                </a>
            </nav>
        @endif

        <div class="sidebar-user">
            <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="sidebar-user-details">
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ auth()->user()->roleLabel() }}</small>
            </span>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Toggle navigation">
                <span></span><span></span><span></span>
            </button>
            <div class="topbar-context">
                <span class="topbar-context-label">CIDS-QUAMES</span>
                <strong class="topbar-page-title">@yield('title', 'Dashboard')</strong>
            </div>
            <div class="topbar-spacer"></div>
            <a class="btn btn-outline-teal btn-sm topbar-notifications" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' unread' : '' }}">
                <svg class="topbar-notification-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"></path></svg>
                <span class="notification-label">Notifications</span>
                @if ($unreadNotificationCount > 0)
                    <span class="notification-count" aria-hidden="true">{{ $unreadNotificationCount }}</span>
                @endif
            </a>
            <div class="topbar-user" role="group" aria-label="Signed in as {{ auth()->user()->name }}, {{ auth()->user()->roleLabel() }}">
                <span class="topbar-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="topbar-user-details">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->roleLabel() }}</small>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-teal btn-sm topbar-signout" type="submit">Sign out</button>
            </form>
        </header>

        <main class="page-content" id="main-content">
            @yield('content')
        </main>
    </div>
    @if (request()->routeIs('submissions.show'))
        @vite('resources/js/app.js')
    @endif
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
