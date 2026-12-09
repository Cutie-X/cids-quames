<?php

namespace App\Policies;

use App\Models\DocumentRequirement;
use App\Models\User;

class DocumentRequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            User::ROLE_HEAD_QUAMES,
            User::ROLE_ASSISTANT_QUAMES,
            User::ROLE_FACULTY,
        ], true);
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function update(User $user, DocumentRequirement $documentRequirement): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function delete(User $user, DocumentRequirement $documentRequirement): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES && ! $documentRequirement->trashed();
    }

    public function restore(User $user, DocumentRequirement $documentRequirement): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES && $documentRequirement->trashed();
    }
}
