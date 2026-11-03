<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Field edits sent from the review screen, optionally with an approval.
 */
class ReviewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('review', $this->document());

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fields' => ['nullable', 'array', 'max:60'],
            'fields.*' => ['nullable'],
            'acknowledge_issues' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function edits(): array
    {
        /** @var array<string, mixed> */
        return $this->validated('fields') ?? [];
    }

    public function document(): Document
    {
        /** @var Document */
        return $this->route('document');
    }
}
