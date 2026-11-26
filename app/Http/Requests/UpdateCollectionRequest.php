<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'collection_status' => ['sometimes', 'string', 'in:planned,in_progress,completed,dropped'],
            'progress' => ['sometimes', 'integer', 'min:0'],
            'user_rating' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10'],
        ];
    }
}
