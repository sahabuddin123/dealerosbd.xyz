<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductDamageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->user()->can('product_damage.edit');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'quantity' => 'required|numeric|min:0.01',
            'reason_id' => 'nullable|integer|exists:damage_reasons,id',
            'custom_reason' => 'nullable|string|max:1000',
            'remarks' => 'nullable|string|max:1000',
            'status' => 'nullable|in:pending,approved,rejected',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'quantity.required' => 'Damage quantity is required',
            'quantity.numeric' => 'Damage quantity must be a number',
            'quantity.min' => 'Damage quantity must be greater than 0',
            'status.in' => 'Invalid status',
        ];
    }
}
