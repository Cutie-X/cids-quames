<?php

namespace App\Http\Requests;

use App\Models\DocumentRequirement;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DocumentRequirement::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'string', 'max:120'],
            'academic_period' => ['required', 'string', 'max:30'],
            'semester' => ['nullable', Rule::in(DocumentRequirement::SEMESTERS)],
            'program' => ['nullable', Rule::in(User::PROGRAMS)],
            'employment_type' => ['nullable', Rule::in(User::EMPLOYMENT_TYPES)],
            'subjects' => ['nullable', 'string', 'max:10000'],
            'faculty_ids' => ['nullable', 'array'],
            'faculty_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_FACULTY)
                    ->whereNull('deleted_at'),
            ],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
