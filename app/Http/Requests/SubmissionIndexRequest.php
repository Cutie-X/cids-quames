<?php

namespace App\Http\Requests;

use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmissionIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', DocumentSubmission::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedStatuses = $this->user()?->role === User::ROLE_HEAD_QUAMES
            ? [
                DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
                DocumentSubmission::STATUS_APPROVED,
                DocumentSubmission::STATUS_REJECTED,
            ]
            : DocumentSubmission::STATUSES;

        return [
            'status' => ['nullable', 'string', Rule::in($allowedStatuses)],
        ];
    }
}
