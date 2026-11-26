<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', 'exists:media,id'],
            'collection_status' => ['nullable', 'string', 'in:planned,in_progress,completed,dropped'],
            'progress' => ['nullable', 'integer', 'min:0'],
            'user_rating' => ['nullable', 'integer', 'min:0', 'max:10'],
        ];
    }
}
