<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductReturnRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->user()->can('product_return.create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'invoice_id' => 'required|integer|exists:transactions,id',
            'sell_line_id' => 'required|integer|exists:transaction_sell_lines,id',
            'quantity' => 'required|numeric|min:0.01',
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
            'invoice_id.required' => 'Invoice is required',
            'invoice_id.exists' => 'Selected invoice does not exist',
            'sell_line_id.required' => 'Product line is required',
            'sell_line_id.exists' => 'Selected product line does not exist',
            'quantity.required' => 'Return quantity is required',
            'quantity.numeric' => 'Return quantity must be a number',
            'quantity.min' => 'Return quantity must be greater than 0',
        ];
    }
}
