<?php

namespace App\Http\Requests;

use App\Models\IsoDocumentReference;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIsoDocumentReferenceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $reference = $this->route('isoDocumentReference');

        return $reference instanceof IsoDocumentReference
            && ($this->user()?->can('update', $reference) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'document_code' => [
                'required',
                'string',
                'max:80',
                Rule::unique('iso_document_references', 'document_code')->ignore($this->route('isoDocumentReference')),
            ],
            'title' => ['required', 'string', 'max:255'],
            'latest_revision' => ['required', 'string', 'max:40'],
            'effective_date' => ['required', 'date'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
