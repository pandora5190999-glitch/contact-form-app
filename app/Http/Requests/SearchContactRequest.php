<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'nullable|string',
            'email' => 'nullable|string',
            'gender' => 'nullable|in:1,2,3',
            'category_id' => 'nullable|exists:categories,id',
            'date' => 'nullable|date_format:Y-m-d',
        ];
    }
}
