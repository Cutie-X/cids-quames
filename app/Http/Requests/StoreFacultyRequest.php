<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role' => ['sometimes', 'required', Rule::in([User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES])],
            'program' => ['required', Rule::in(User::PROGRAMS)],
            'employment_type' => [
                Rule::requiredIf($this->accountRole() === User::ROLE_FACULTY),
                'nullable',
                Rule::in(User::EMPLOYMENT_TYPES),
            ],
            'subject_assignments' => ['nullable', 'string', 'max:10000'],
        ];
    }

    private function accountRole(): string
    {
        return (string) $this->input('role', User::ROLE_FACULTY);
    }
}
