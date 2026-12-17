@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="page-heading profile-page-heading">
    <div>
        <p class="eyebrow mb-2">Account settings</p>
        <h1>Your profile</h1>
        <p class="text-secondary mb-0">View and update the details associated with your account.</p>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<section class="profile-layout profile-page-layout">
    <aside class="content-card profile-summary-card">
        <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
        <h2 class="h5 mb-1 profile-summary-name">{{ $user->name }}</h2>
        <p class="text-secondary mb-3 profile-summary-email">{{ $user->email }}</p>
        <div class="profile-badges profile-badges-vertical">
            <span class="role-badge">{{ $user->roleLabel() }}</span>
            @if ($user->program)
                <span class="status-pill status-approved">Program · {{ $user->program }}</span>
            @endif
            @if ($user->employment_type)
                <span class="status-pill status-under-review">{{ $user->employment_type }}</span>
            @endif
        </div>
        <div class="profile-summary-note">
            <strong>Account control</strong>
            <p class="text-secondary mb-0">Role assignments are managed by QUAMES.</p>
        </div>
    </aside>

    <section class="content-card profile-form-card profile-edit-card">
        <div class="section-heading">
            <div>
                <h2 class="h5 mb-1">Profile information</h2>
                <p class="text-secondary mb-0">Keep your contact and employment details current.</p>
            </div>
        </div>
        <form class="profile-edit-form" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <fieldset class="profile-edit-section">
                <legend class="profile-edit-section-title">Personal information</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </fieldset>
            <fieldset class="profile-edit-section">
                <legend class="profile-edit-section-title">Program and employment</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="program" class="form-label">Program</label>
                        <select id="program" name="program" class="form-select @error('program') is-invalid @enderror">
                            <option value="">Select a program</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program }}" @selected(old('program', $user->program) === $program)>{{ $program }}</option>
                            @endforeach
                        </select>
                        @error('program')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="employment_type" class="form-label">Employment type</label>
                        <select id="employment_type" name="employment_type" class="form-select @error('employment_type') is-invalid @enderror">
                            <option value="">Select employment type</option>
                            @foreach ($employmentTypes as $employmentType)
                                <option value="{{ $employmentType }}" @selected(old('employment_type', $user->employment_type) === $employmentType)>{{ $employmentType }}</option>
                            @endforeach
                        </select>
                        @error('employment_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </fieldset>
            <div class="profile-actions profile-edit-actions">
                <button type="submit" class="btn btn-teal">Save changes</button>
            </div>
        </form>
    </section>
</section>
@endsection
