<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'bail',
                'required',
                'string',
                'max:50',
                'unique:tags,nama',
            ],
        ];
    }
}
