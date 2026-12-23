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
            'content' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'content')
                    ->ignore($this->route('category')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'カテゴリー名を入力してください。',
            'content.string' => 'カテゴリー名は文字列で入力してください。',
            'content.max' => 'カテゴリー名は255文字以内で入力してください。',
            'content.unique' => 'このカテゴリーはすでに登録されています。',
        ];
    }
}
