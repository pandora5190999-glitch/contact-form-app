<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('keyword')) {
            $keyword = $this->input('keyword');

            if (is_string($keyword)) {
                if (str_contains($keyword, '@')) {
                    $this->merge([
                        'email' => $keyword,
                    ]);
                } else {
                    $this->merge([
                        'name' => $keyword,
                    ]);
                }
            }
        }

        if (in_array($this->input('gender'), [0, '0'], true)) {
            $this->merge([
                'gender' => null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'keyword' => 'nullable|string|max:255',
            'name' => 'nullable|string',
            'email' => 'nullable|string',
            'gender' => 'nullable|integer|in:1,2,3',
            'category_id' => 'nullable|integer|exists:categories,id',
            'date' => 'nullable|date_format:Y-m-d',
        ];
    }
}
