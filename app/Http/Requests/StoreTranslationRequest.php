<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'locale' => 'required|string|max:10',
            // unique by (t_key, locale)
            't_key' => [
                'required','string','max:255',
                Rule::unique('translations','t_key')->where(function ($q) {
                    return $q->where('locale', $this->input('locale'));
                }),
            ],
            'content' => 'required|string',
            'namespace' => 'nullable|string|max:255',
            'group' => 'nullable|string|max:255',
            'tags' => 'array',
            'tags.*' => 'string|max:64',
        ];
    }
}
