<?php

namespace App\Policies;

use App\Models\DocumentSubmission;
use App\Models\User;

class DocumentSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            || $user->role === User::ROLE_FACULTY
            || ($user->role === User::ROLE_ASSISTANT_QUAMES
                && in_array($user->program, User::PROGRAMS, true));
    }

    public function view(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            || $this->assistantCanAccess($user, $documentSubmission)
            || ($user->role === User::ROLE_FACULTY && $documentSubmission->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_FACULTY;
    }

    public function update(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_FACULTY
            && $documentSubmission->user_id === $user->id
            && in_array($documentSubmission->status, [
                DocumentSubmission::STATUS_SUBMITTED,
                DocumentSubmission::STATUS_NEEDS_CORRECTION,
            ], true);
    }

    public function delete(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_FACULTY
            && $documentSubmission->user_id === $user->id
            && in_array($documentSubmission->status, [
                DocumentSubmission::STATUS_SUBMITTED,
                DocumentSubmission::STATUS_NEEDS_CORRECTION,
            ], true)
            && ! $documentSubmission->trashed();
    }

    public function restore(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_FACULTY
            && $documentSubmission->user_id === $user->id
            && in_array($documentSubmission->status, [
                DocumentSubmission::STATUS_SUBMITTED,
                DocumentSubmission::STATUS_NEEDS_CORRECTION,
            ], true)
            && $documentSubmission->trashed();
    }

    public function assistantReview(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_ASSISTANT_QUAMES
            && $this->assistantCanAccess($user, $documentSubmission)
            && in_array($documentSubmission->status, [
                DocumentSubmission::STATUS_SUBMITTED,
                DocumentSubmission::STATUS_UNDER_REVIEW,
            ], true);
    }

    public function headReview(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_HEAD_QUAMES
            && in_array($documentSubmission->status, [
                DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
                DocumentSubmission::STATUS_RECOMMENDED,
            ], true);
    }

    private function assistantCanAccess(User $user, DocumentSubmission $documentSubmission): bool
    {
        return $user->role === User::ROLE_ASSISTANT_QUAMES
                && in_array($user->program, User::PROGRAMS, true)
                && $documentSubmission->faculty->program === $user->program;
    }
}
