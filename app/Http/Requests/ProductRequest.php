<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $required = $this->isMethod('PATCH') ? 'sometimes|required' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'sku' => [$required, 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product)],
            'price' => [$required, 'numeric', 'gt:0', 'decimal:0,2'],
            'stock_quantity' => [$required, 'integer', 'min:0'],
            'status' => [$required, 'boolean'],
        ];
    }
}
