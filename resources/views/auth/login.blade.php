@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<main class="auth-shell">
    <section class="auth-card">
        <div class="brand-mark mb-4" aria-hidden="true">Q</div>
        <p class="eyebrow mb-2">CIDS-QUAMES</p>
        <h1 class="h3 mb-2">Welcome back</h1>
        <p class="text-secondary mb-4">Sign in to continue to your workspace.</p>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-check mb-4">
                <input id="remember" name="remember" type="checkbox" class="form-check-input" value="1">
                <label for="remember" class="form-check-label">Remember me</label>
            </div>
            <button type="submit" class="btn btn-teal w-100">Sign in</button>
        </form>
    </section>
</main>
@endsection
