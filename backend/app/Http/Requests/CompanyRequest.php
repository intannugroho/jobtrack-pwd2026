<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:150',
            ],
            'website' => [
                'nullable',
                'string',
                'url:http,https',
                'max:255',
            ],
            'lokasi' => [
                'nullable',
                'string',
                'max:100',
            ],
            'user_id' => [
                'prohibited',
            ],
        ];
    }
}
