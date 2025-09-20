<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('translation')?->id ?? $this->route('id');
        $tKeyRule = ['sometimes','required','string','max:255'];
        $localeRule = ['sometimes','required','string','max:10'];

        // If either t_key or locale changes, enforce composite uniqueness ignoring current row
        // We add two conditional rules to cover both cases
        $tKeyRule[] = Rule::unique('translations','t_key')
            ->ignore($id)
            ->where(fn($q) => $q->where('locale', $this->input('locale', $this->route('translation')?->locale)));

        $localeRule[] = Rule::unique('translations','locale') // checked via where on t_key
            ->where(fn($q) => $q->where('t_key', $this->input('t_key', $this->route('translation')?->t_key)))
            ->ignore($id);

        return [
            't_key' => $tKeyRule,
            'locale' => $localeRule,
            'content' => 'sometimes|required|string',
            'namespace' => 'nullable|string|max:255',
            'group' => 'nullable|string|max:255',
            'tags' => 'sometimes|array',
            'tags.*' => 'string|max:64',
        ];
    }
}
