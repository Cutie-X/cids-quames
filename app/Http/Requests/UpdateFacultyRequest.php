<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $faculty = $this->route('faculty');

        return $faculty instanceof User && ($this->user()?->can('update', $faculty) ?? false);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->route('faculty')),
            ],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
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
        $account = $this->route('faculty');
        $defaultRole = $account instanceof User ? $account->role : User::ROLE_FACULTY;

        return (string) $this->input('role', $defaultRole);
    }
}
