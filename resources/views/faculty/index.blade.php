@extends('layouts.app')

@section('title', 'User accounts')

@section('content')
<div class="page-heading user-accounts-heading">
    <div>
        <p class="eyebrow mb-2">Head QUAMES</p>
        <h1>User accounts</h1>
        <p class="text-secondary mb-0">Manage Faculty and program-assigned Assistant QUAMES accounts.</p>
    </div>
    <a class="btn btn-teal" href="{{ route('faculty.create') }}">Add account</a>
</div>

<div class="resource-tabs user-account-tabs mb-4" aria-label="User account views">
    <a class="btn {{ $isTrash ? 'btn-soft-blue' : 'btn-teal' }}" href="{{ route('faculty.index') }}">Active accounts</a>
    <a class="btn {{ $isTrash ? 'btn-teal' : 'btn-soft-blue' }}" href="{{ route('faculty.index', ['trash' => 1]) }}">Trash</a>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

<section class="content-card user-account-panel">
    @if ($facultyMembers->isEmpty())
        <div class="empty-state user-account-empty-state">
            <span class="empty-state-mark" aria-hidden="true">U</span>
            <h2 class="h5">{{ $isTrash ? 'Trash is empty' : 'No accounts yet' }}</h2>
            <p class="text-secondary mb-0">Create an account to add it to the system.</p>
        </div>
    @else
        <div class="table-responsive user-account-table-scroll">
            <table class="table align-middle user-account-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Account</th>
                        <th scope="col">Role</th>
                        <th scope="col">Program</th>
                        <th scope="col">Employment</th>
                        <th scope="col">Subject assignments</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facultyMembers as $faculty)
                        <tr>
                            <td class="account-identity-cell">
                                <strong class="account-name">{{ $faculty->name }}</strong>
                                <div class="text-secondary small account-email">{{ $faculty->email }}</div>
                                <span class="account-status-badge {{ $isTrash ? 'account-status-inactive' : 'account-status-active' }}">
                                    {{ $isTrash ? 'In trash' : 'Active' }}
                                </span>
                            </td>
                            <td>
                                <span class="account-role-badge {{ $faculty->role === \App\Models\User::ROLE_ASSISTANT_QUAMES ? 'account-role-assistant' : 'account-role-faculty' }}">
                                    {{ $faculty->roleLabel() }}
                                </span>
                            </td>
                            <td>{{ $faculty->program ?? '—' }}</td>
                            <td>{{ $faculty->employment_type ?? '—' }}</td>
                            <td class="assignment-cell">{{ $faculty->subject_assignments ?: '—' }}</td>
                            <td class="text-end account-action-cell">
                                <div class="account-actions">
                                    @if ($isTrash)
                                        <form class="d-inline" method="POST" action="{{ route('faculty.restore', $faculty->id) }}">
                                            @csrf
                                            <button class="btn btn-outline-teal btn-sm" type="submit">Restore</button>
                                        </form>
                                    @else
                                        <a class="btn btn-outline-teal btn-sm" href="{{ route('faculty.edit', $faculty) }}">Edit</a>
                                        <form class="d-inline" method="POST" action="{{ route('faculty.destroy', $faculty) }}" onsubmit="return confirm('Move this account to trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Move to Trash</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
