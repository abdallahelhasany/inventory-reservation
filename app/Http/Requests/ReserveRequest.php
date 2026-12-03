<?php

namespace App\Http\Requests;

use App\Models\StockLevel;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReserveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'exists:products,sku'],
            'location' => ['required', 'string', 'exists:locations,code'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('inventory.max_quantity_per_reservation')],
            'ttl_seconds' => ['nullable', 'integer', 'between:10,'.config('inventory.max_ttl_seconds')],
            'holder' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->stockLevel()) {
                    $validator->errors()->add('location', 'This SKU is not stocked at that location.');
                }
            },
        ];
    }

    public function stockLevel(): ?StockLevel
    {
        return StockLevel::query()
            ->whereHas('product', fn ($q) => $q->where('sku', $this->input('sku')))
            ->whereHas('location', fn ($q) => $q->where('code', $this->input('location')))
            ->first();
    }
}
