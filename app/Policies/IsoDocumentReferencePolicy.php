<?php

namespace App\Policies;

use App\Models\IsoDocumentReference;
use App\Models\User;

class IsoDocumentReferencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function update(User $user, IsoDocumentReference $isoDocumentReference): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function delete(User $user, IsoDocumentReference $isoDocumentReference): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES && ! $isoDocumentReference->trashed();
    }

    public function restore(User $user, IsoDocumentReference $isoDocumentReference): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES && $isoDocumentReference->trashed();
    }
}
