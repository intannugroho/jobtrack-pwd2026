<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return [
            'company_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('companies', 'id')->where(
                    'user_id',
                    $this->user('api')->id
                ),
            ],

            'posisi' => [
                'required',
                'string',
                'max:150',
            ],

            'status' => [
                'bail',
                $this->isMethod('POST') ? 'sometimes' : 'required',
                'string',
                Rule::in(Application::STATUSES),
            ],

            'sumber' => [
                'required',
                'string',
                'max:100',
            ],

            'tanggal_apply' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'catatan' => [
                'required',
                'string',
                'max:5000',
            ],

            'user_id' => [
                'prohibited',
            ],
        ];
    }
}
