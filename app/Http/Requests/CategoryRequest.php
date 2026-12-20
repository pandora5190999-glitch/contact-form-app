<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contact' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'contact')
                    ->ignore($this->route('category')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'contact.required' => 'カテゴリー名を入力してください。',
            'contact.string' => 'カテゴリー名は文字列で入力してください。',
            'contact.max' => 'カテゴリー名は255文字以内で入力してください。',
            'contact.unique' => 'このカテゴリーはすでに登録されています。',
        ];
    }
}
