<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id' => [
                'sometimes',
                'integer',
                Rule::exists('plans', 'id')
                    ->where('merchant_id', $this->user()->merchant_id),
            ],

            'end_date' => [
                'sometimes',
                'nullable',
                'date',
            ],
        ];
    }
}
