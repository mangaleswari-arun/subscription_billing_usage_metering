<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'merchant_id' => 'required|integer|exists:merchants,id',

            'name' => 'required|string|max:255',

            'base_price' => 'required|numeric|min:0',

            'billing_cycle' => 'required|in:monthly,yearly',

            'included_units' => 'required|integer|min:0',

            'overage_rate' => 'required|numeric|min:0',
        ];
    }
}
