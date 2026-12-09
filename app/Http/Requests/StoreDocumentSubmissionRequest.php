<?php

namespace App\Http\Requests;

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class StoreDocumentSubmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', DocumentSubmission::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'document_requirement_id' => [
                'required',
                'integer',
                Rule::exists('document_requirements', 'id')->whereNull('deleted_at'),
            ],
            'iso_document_reference_id' => [
                'required',
                'integer',
                Rule::exists('iso_document_references', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'selected_iso_revision' => ['required', 'string', 'max:40'],
            'file' => ['required', File::types(['pdf'])->max('10mb')],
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

                $requirement = DocumentRequirement::with('targetFaculty')
                    ->find($this->integer('document_requirement_id'));
                $user = $this->user();

                if (
                    $requirement !== null
                    && $user instanceof User
                    && ! $requirement->isAssignedToFaculty($user)
                ) {
                    $validator->errors()->add(
                        'document_requirement_id',
                        'This requirement is not assigned to your faculty profile.',
                    );
                }
            },
        ];
    }
}
