<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            || $user->role === User::ROLE_FACULTY
            || ($user->role === User::ROLE_ASSISTANT_QUAMES
                && in_array($user->program, User::PROGRAMS, true));
    }

    public function view(User $user, Announcement $announcement): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $user->role === User::ROLE_HEAD_QUAMES
            || ($user->role === User::ROLE_FACULTY
                && ($announcement->program === null || $announcement->program === $user->program))
            || ($user->role === User::ROLE_ASSISTANT_QUAMES
                && ($announcement->program === null || $announcement->program === $user->program));
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES;
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->create($user);
    }
}
