<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function update(User $user, User $faculty): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            && in_array($faculty->role, [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES], true)
            && ! $faculty->trashed();
    }

    public function delete(User $user, User $faculty): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            && in_array($faculty->role, [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES], true)
            && $user->id !== $faculty->id
            && ! $faculty->trashed();
    }

    public function restore(User $user, User $faculty): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            && in_array($faculty->role, [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES], true)
            && $user->id !== $faculty->id
            && $faculty->trashed();
    }
}
