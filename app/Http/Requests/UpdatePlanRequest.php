<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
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
            'name' => 'sometimes|required|string|max:255',

            'base_price' => 'sometimes|required|numeric|min:0',

            'billing_cycle' => 'sometimes|required|in:monthly,yearly',

            'included_units' => 'sometimes|required|integer|min:0',

            'overage_rate' => 'sometimes|required|numeric|min:0',
        ];
    }
}
