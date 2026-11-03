<?php

namespace App\Http\Requests;

use App\Models\Document;
use App\Models\DocumentType;
use App\Services\Extraction\UploadLimits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Document::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $limits = app(UploadLimits::class);

        return [
            'files' => ['required', 'array', 'min:1', 'max:'.$limits->maxFilesPerUpload()],
            'files.*' => ['required', 'file', 'mimes:'.implode(',', $limits->extensions()), 'max:'.$limits->maxFileSizeKilobytes()],
            'document_type_id' => [
                'nullable',
                'integer',
                Rule::exists('document_types', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $limits = app(UploadLimits::class);

        return [
            'files.required' => 'Choose at least one file to upload.',
            'files.max' => 'You can upload up to :max files at a time.',
            'files.*.mimes' => 'Only PDF, JPG and PNG files are supported.',
            'files.*.max' => 'Each file must be '.Number::fileSize($limits->maxFileSizeKilobytes() * 1024).' or smaller.',
            'files.*.uploaded' => 'A file failed to upload. It may be larger than '.Number::fileSize($limits->maxFileSizeKilobytes() * 1024).'.',
            'document_type_id.exists' => 'Choose one of your document types.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $remaining = app(UploadLimits::class)->remainingDocumentsFor($this->user());

                if ($remaining === null || $validator->errors()->has('files')) {
                    return;
                }

                $requested = count($this->file('files', []));

                if ($requested > $remaining) {
                    $validator->errors()->add('files', $remaining === 0
                        ? 'This demo account has reached its document limit. Delete a few documents to upload more.'
                        : "This demo account can upload {$remaining} more ".($remaining === 1 ? 'document' : 'documents').'.');
                }
            },
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedFiles(): array
    {
        /** @var list<UploadedFile> */
        return array_values($this->file('files', []));
    }

    public function documentType(): ?DocumentType
    {
        return $this->filled('document_type_id')
            ? $this->user()?->documentTypes()->find($this->integer('document_type_id'))
            : null;
    }
}
