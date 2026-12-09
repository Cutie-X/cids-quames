<?php

namespace App\Http\Requests;

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UpdateDocumentSubmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $submission = $this->route('documentSubmission');

        return $submission instanceof DocumentSubmission
            && ($this->user()?->can('update', $submission) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $submission = $this->route('documentSubmission');

        return [
            'document_requirement_id' => [
                'required',
                'integer',
                Rule::exists('document_requirements', 'id')->where(function ($query) use ($submission): void {
                    $query->whereNull('deleted_at');

                    if ($submission instanceof DocumentSubmission) {
                        $query->orWhere('id', $submission->document_requirement_id);
                    }
                }),
            ],
            'iso_document_reference_id' => [
                'required',
                'integer',
                Rule::exists('iso_document_references', 'id')->where(function ($query) use ($submission): void {
                    $query->whereNull('deleted_at');

                    if ($submission instanceof DocumentSubmission) {
                        $query->orWhere('id', $submission->iso_document_reference_id);
                    }
                }),
            ],
            'selected_iso_revision' => ['required', 'string', 'max:40'],
            'file' => ['nullable', File::types(['pdf'])->max('10mb')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('file');

                if ($file instanceof UploadedFile && ! $file->isValid()) {
                    $validator->errors()->forget('file');
                    $validator->errors()->add(
                        'file',
                        $file->getError() === UPLOAD_ERR_NO_TMP_DIR
                            ? 'The server is missing a writable temporary upload directory. Contact the administrator.'
                            : ($file->getErrorMessage() ?: 'The PDF file failed to upload. Please select it again.'),
                    );

                    return;
                }

                if ($validator->errors()->has('document_requirement_id')) {
                    return;
                }

                $submission = $this->route('documentSubmission');
                $requirement = DocumentRequirement::withTrashed()
                    ->with('targetFaculty')
                    ->find($this->integer('document_requirement_id'));
                $user = $this->user();
                $reference = IsoDocumentReference::withTrashed()
                    ->find($this->integer('iso_document_reference_id'));

                if (
                    $requirement !== null
                    && $user instanceof User
                    && ! $requirement->isAssignedToFaculty($user)
                    && (! $submission instanceof DocumentSubmission
                        || $requirement->id !== $submission->document_requirement_id)
                ) {
                    $validator->errors()->add(
                        'document_requirement_id',
                        'This requirement is not assigned to your faculty profile.',
                    );
                }

                if (
                    $reference !== null
                    && (! $reference->is_active || $reference->trashed())
                    && $submission instanceof DocumentSubmission
                    && $reference->id !== $submission->iso_document_reference_id
                ) {
                    $validator->errors()->add(
                        'iso_document_reference_id',
                        'Select an active ISO document reference.',
                    );
                }
            },
        ];
    }
}
