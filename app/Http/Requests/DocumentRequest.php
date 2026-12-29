<?php

namespace App\Http\Requests;

use App\Support\EditorContent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class DocumentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            // Sent as a JSON string: Laravel trims nested strings, which would eat spaces between words.
            'content' => ['sometimes', 'required', 'string', 'max:2000000', function (string $attribute, mixed $value, Closure $fail) {
                if (! EditorContent::isValid((string) $value)) {
                    $fail('The document contains content that is not supported.');
                }
            }],
            'version' => $this->isMethod('patch') ? ['required_with:content', 'integer'] : ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Give the document a name.',
            'content.max' => 'This document is too large to save.',
        ];
    }
}
