<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return [
            'jenis' => [
                'required',
                'string',
                'max:50',
            ],
            'jadwal' => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],
            'catatan' => [
                'required',
                'string',
                'max:5000',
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
