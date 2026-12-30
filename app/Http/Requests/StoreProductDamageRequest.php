<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductDamageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->user()->can('product_damage.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'product_id' => 'required|integer|exists:products,id',
            'variation_id' => 'nullable|integer|exists:variations,id',
            'location_id' => 'required|integer|exists:business_locations,id',
            'quantity' => 'required|numeric|min:0.01',
            'source_type' => 'required|in:invoice,inventory,opening_stock',
            'invoice_id' => 'nullable|integer|exists:transactions,id',
            'sell_line_id' => 'nullable|integer|exists:transaction_sell_lines,id',
            'reason_id' => 'nullable|integer|exists:damage_reasons,id',
            'custom_reason' => 'nullable|string|max:1000',
            'remarks' => 'nullable|string|max:1000',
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
            'product_id.required' => 'Product is required',
            'product_id.exists' => 'Selected product does not exist',
            'location_id.required' => 'Location is required',
            'location_id.exists' => 'Selected location does not exist',
            'quantity.required' => 'Damage quantity is required',
            'quantity.numeric' => 'Damage quantity must be a number',
            'quantity.min' => 'Damage quantity must be greater than 0',
            'source_type.required' => 'Source type is required',
            'source_type.in' => 'Invalid source type',
        ];
    }
}
