<?php

namespace App\Http\Requests;

use App\Models\DocumentSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HeadSubmissionReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $submission = $this->route('documentSubmission');

        return $submission instanceof DocumentSubmission
            && ($this->user()?->can('headReview', $submission) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(DocumentSubmission::HEAD_REVIEW_STATUSES)],
            'head_remarks' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
