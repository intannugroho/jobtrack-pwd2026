<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncApplicationTagsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return [
            'tag_ids' => [
                'present',
                'array',
                'list',
                'max:50',
            ],

            'tag_ids.*' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'distinct',
                'exists:tags,id',
            ],

            'application_id' => [
                'prohibited',
            ],

            'user_id' => [
                'prohibited',
            ],
        ];
    }
}
