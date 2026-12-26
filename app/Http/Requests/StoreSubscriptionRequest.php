<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (is_numeric($this->input('merchant_id'))) {
            abort_unless(
                (int) $this->input('merchant_id') === (int) $this->user()->merchant_id,
                404,
            );
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'merchant_id' => [
                'required',
                'integer',
                Rule::in([(int) $this->user()->merchant_id]),
            ],

            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('merchant_id', $this->user()->merchant_id),
            ],

            'plan_id' => [
                'required',
                'integer',
                Rule::exists('plans', 'id')
                    ->where('merchant_id', $this->user()->merchant_id),
            ],

            'start_date' => [
                'nullable',
                'date',
            ],
        ];
    }
}
