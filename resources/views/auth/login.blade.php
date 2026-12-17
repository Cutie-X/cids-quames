@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<main class="login-shell">
    <section class="login-card" aria-labelledby="login-heading">
        <header class="login-brand">
            <span class="login-brand-mark" aria-hidden="true">Q</span>
            <span class="login-brand-copy">
                <span class="login-brand-name">CIDS-QUAMES</span>
                <span class="login-brand-caption">Compliance workspace</span>
            </span>
        </header>

        <div class="login-intro">
            <p class="login-eyebrow">Account access</p>
            <h1 id="login-heading">Welcome back</h1>
            <p>Sign in to continue to your workspace.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="login-field">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control login-input @error('email') is-invalid @enderror" autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if ($errors->has('email')) aria-describedby="email-error" @endif required autofocus>
                @error('email')
                    <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="login-field">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" class="form-control login-input @error('password') is-invalid @enderror" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('password')) aria-describedby="password-error" @endif required>
                @error('password')
                    <div id="password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="login-options">
                <input id="remember" name="remember" type="checkbox" class="form-check-input" value="1">
                <label for="remember" class="form-check-label">Remember me</label>
            </div>
            <button type="submit" class="btn btn-teal login-submit w-100">Sign in</button>
        </form>
    </section>
</main>
@endsection
