<?php

namespace App\Http\Requests;

use App\Models\DocumentRequirement;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $requirement = $this->route('document_requirement');

        return $requirement instanceof DocumentRequirement
            && ($this->user()?->can('update', $requirement) ?? false);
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
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $requirement = $this->route('document_requirement');

                if ($validator->errors()->has('due_date')) {
                    return;
                }

                $newDueDate = $this->date('due_date')?->toDateString();
                $previousDueDate = $requirement instanceof DocumentRequirement
                    ? $requirement->due_date?->toDateString()
                    : null;

                if (
                    $requirement instanceof DocumentRequirement
                    && $newDueDate !== $previousDueDate
                    && blank($this->input('reason'))
                ) {
                    $validator->errors()->add('reason', 'A reason is required when changing the deadline.');
                }
            },
        ];
    }
}
