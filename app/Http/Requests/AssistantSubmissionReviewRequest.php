<?php

namespace App\Http\Requests;

use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use JsonException;

class AssistantSubmissionReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $submission = $this->route('documentSubmission');

        return $submission instanceof DocumentSubmission
            && ($this->user()?->can('assistantReview', $submission) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(DocumentSubmission::ASSISTANT_STATUSES)],
            'iso_validation_status' => ['required', Rule::in(DocumentSubmission::ISO_VALIDATION_STATUSES)],
            'assistant_remarks' => ['nullable', 'string', 'max:5000'],
            'annotations' => ['nullable', 'array', 'max:40'],
            'annotations.*' => ['required', 'array:type,page,color,note,x,y,radius,points'],
            'annotations.*.type' => ['required', Rule::in(DocumentSubmissionHistory::ANNOTATION_TYPES)],
            'annotations.*.page' => ['required', 'integer', 'min:1', 'max:1000'],
            'annotations.*.color' => ['required', Rule::in(DocumentSubmissionHistory::ANNOTATION_COLORS)],
            'annotations.*.note' => ['required', 'string', 'max:1000'],
            'annotations.*.x' => ['nullable', 'numeric', 'between:0,1'],
            'annotations.*.y' => ['nullable', 'numeric', 'between:0,1'],
            'annotations.*.radius' => ['nullable', 'numeric', 'gt:0', 'max:1'],
            'annotations.*.points' => ['nullable', 'array', 'min:2', 'max:250'],
            'annotations.*.points.*' => ['required', 'array:x,y'],
            'annotations.*.points.*.x' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.points.*.y' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $annotations = $this->input('annotations');

        if (! is_string($annotations)) {
            return;
        }

        try {
            $decodedAnnotations = json_decode($annotations, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return;
        }

        if (is_array($decodedAnnotations)) {
            $this->merge(['annotations' => $decodedAnnotations]);
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $annotations = $this->input('annotations');

                if (! is_array($annotations) || count($annotations) > 40) {
                    return;
                }

                foreach ($annotations as $index => $annotation) {
                    if (! is_array($annotation)) {
                        continue;
                    }

                    $type = $annotation['type'] ?? null;
                    $requiredFields = match ($type) {
                        'pen' => ['points'],
                        'circle' => ['x', 'y', 'radius'],
                        'note' => ['x', 'y'],
                        default => [],
                    };
                    $allowedFields = array_merge(
                        ['type', 'page', 'color', 'note'],
                        $requiredFields,
                    );

                    foreach (array_diff(array_keys($annotation), $allowedFields) as $field) {
                        $validator->errors()->add(
                            "annotations.$index.$field",
                            'This annotation field is not supported.',
                        );
                    }

                    foreach ($requiredFields as $field) {
                        if (! array_key_exists($field, $annotation) || $annotation[$field] === null) {
                            $validator->errors()->add(
                                "annotations.$index.$field",
                                'This field is required for this annotation.',
                            );
                        }
                    }
                }
            },
        ];
    }
}
