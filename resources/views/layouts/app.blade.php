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
            <span class="brand-word">CIDS-QUAMES</span>
        </a>
        <div class="sidebar-section-label">Workspace</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">D</span><span class="nav-text">Overview</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('submissions.*') ? 'active' : '' }}" href="{{ route('submissions.index') }}" aria-current="{{ request()->routeIs('submissions.*') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">S</span><span class="nav-text">Submissions</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('requirements.*') ? 'active' : '' }}" href="{{ route('requirements.index') }}" aria-current="{{ request()->routeIs('requirements.*') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">R</span><span class="nav-text">Requirements &amp; Deadlines</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}" href="{{ route('announcements.index') }}" aria-current="{{ request()->routeIs('announcements.*') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">A</span><span class="nav-text">Announcements</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('repository.*') ? 'active' : '' }}" href="{{ route('repository.index') }}" aria-current="{{ request()->routeIs('repository.*') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">R</span><span class="nav-text">Approved repository</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}" aria-current="{{ request()->routeIs('profile.*') ? 'page' : 'false' }}">
                <span class="nav-icon" aria-hidden="true">P</span><span class="nav-text">Profile</span>
            </a>
        </nav>

        @if (auth()->user()->role === \App\Models\User::ROLE_HEAD_QUAMES)
            <div class="sidebar-section-label mt-4">Head QUAMES</div>
            <div class="sidebar-nav">
                <a class="sidebar-link {{ request()->routeIs('faculty.*') ? 'active' : '' }}" href="{{ route('faculty.index') }}" aria-current="{{ request()->routeIs('faculty.*') ? 'page' : 'false' }}">
                    <span class="nav-icon" aria-hidden="true">U</span><span class="nav-text">User accounts</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('iso-references.*') ? 'active' : '' }}" href="{{ route('iso-references.index') }}" aria-current="{{ request()->routeIs('iso-references.*') ? 'page' : 'false' }}">
                    <span class="nav-icon" aria-hidden="true">I</span><span class="nav-text">ISO References</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('analytics') ? 'active' : '' }}" href="{{ route('analytics') }}" aria-current="{{ request()->routeIs('analytics') ? 'page' : 'false' }}">
                    <span class="nav-icon" aria-hidden="true">A</span><span class="nav-text">Analytics</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}" aria-current="{{ request()->routeIs('activity-logs.*') ? 'page' : 'false' }}">
                    <span class="nav-icon" aria-hidden="true">L</span><span class="nav-text">System activity</span>
                </a>
            </div>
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
            <div class="topbar-spacer"></div>
            <a class="btn btn-outline-teal btn-sm" href="{{ route('notifications.index') }}">
                Notifications
                @if ($unreadNotificationCount > 0)
                    <span class="badge text-bg-danger">{{ $unreadNotificationCount }}</span>
                @endif
            </a>
            <span class="topbar-user">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-teal btn-sm" type="submit">Sign out</button>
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
