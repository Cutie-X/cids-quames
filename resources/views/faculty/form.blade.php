@extends('layouts.app')

@section('title', $faculty->exists ? 'Edit faculty' : 'Add faculty')

@section('content')
@php
    $accountRole = old('role', $faculty->role ?? \App\Models\User::ROLE_FACULTY);
@endphp
<div class="page-heading user-account-form-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES / Accounts</p>
        <h1>{{ $faculty->exists ? 'Edit account' : 'Create account' }}</h1>
        <p class="text-secondary mb-0">Manage Faculty and program-assigned Assistant QUAMES accounts.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('faculty.index') }}">Back to accounts</a>
</div>

<section class="content-card profile-card user-account-form-card">
    <form class="user-account-form" method="POST" action="{{ $faculty->exists ? route('faculty.update', $faculty) : route('faculty.store') }}">
        @csrf
        @if ($faculty->exists)
            @method('PUT')
        @endif
        <fieldset class="user-account-form-section">
            <legend class="user-account-form-section-title">Account identity and role</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $faculty->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $faculty->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="role" class="form-label">Role</label>
                    <select id="role" name="role" class="form-select user-role-select @error('role') is-invalid @enderror" required>
                        <option value="{{ \App\Models\User::ROLE_FACULTY }}" @selected($accountRole === \App\Models\User::ROLE_FACULTY)>Faculty</option>
                        <option value="{{ \App\Models\User::ROLE_ASSISTANT_QUAMES }}" @selected($accountRole === \App\Models\User::ROLE_ASSISTANT_QUAMES)>Assistant QUAMES</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="program" class="form-label">Program</label>
                    <select id="program" name="program" class="form-select @error('program') is-invalid @enderror" required>
                        <option value="">Select a program</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program }}" @selected(old('program', $faculty->program) === $program)>{{ $program }}</option>
                        @endforeach
                    </select>
                    @error('program')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="user-account-form-section">
            <legend class="user-account-form-section-title">Profile details</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="employment_type" class="form-label">Employment type</label>
                    <select id="employment_type" name="employment_type" class="form-select @error('employment_type') is-invalid @enderror">
                        <option value="">Not applicable to Assistant QUAMES</option>
                        @foreach ($employmentTypes as $employmentType)
                            <option value="{{ $employmentType }}" @selected(old('employment_type', $faculty->employment_type) === $employmentType)>{{ $employmentType }}</option>
                        @endforeach
                    </select>
                    @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="subject_assignments" class="form-label">Subject assignments <span class="text-secondary">(Faculty only)</span></label>
                    <textarea id="subject_assignments" name="subject_assignments" rows="3" class="form-control @error('subject_assignments') is-invalid @enderror">{{ old('subject_assignments', $faculty->subject_assignments) }}</textarea>
                    <div class="form-text">Optional. Separate assigned subject codes or sections with commas or new lines.</div>
                    @error('subject_assignments')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="user-account-form-section">
            <legend class="user-account-form-section-title">Password</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="password" class="form-label">{{ $faculty->exists ? 'New password (optional)' : 'Password' }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" @required(! $faculty->exists)>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($faculty->exists)
                        <div class="form-text">Leave blank to keep the current password.</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                </div>
            </div>
        </fieldset>
        <div class="profile-actions user-account-form-actions">
            <button type="submit" class="btn btn-teal">{{ $faculty->exists ? 'Save changes' : 'Create account' }}</button>
        </div>
    </form>
    @if ($faculty->exists)
        <div class="profile-actions user-account-delete-actions">
            <form method="POST" action="{{ route('faculty.destroy', $faculty) }}" onsubmit="return confirm('Move this account to trash?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Move to Trash</button>
            </form>
        </div>
    @endif
</section>
@endsection
