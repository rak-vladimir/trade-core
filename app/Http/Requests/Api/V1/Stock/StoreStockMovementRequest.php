<?php

namespace App\Http\Requests\Api\V1\Stock;

use App\Rules\PositiveQuantity;
use App\Rules\QuantityDecimalPlaces;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class StoreStockMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function productIdRules(): array
    {
        return [
            'required',
            'integer',
            Rule::exists('products', 'id')
                ->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereNull('deleted_at')),
        ];
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function warehouseIdRules(): array
    {
        return [
            'required',
            'integer',
            Rule::exists('warehouses', 'id')
                ->where('is_active', true),
        ];
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function quantityRules(): array
    {
        return [
            'required',
            new PositiveQuantity(),
            new QuantityDecimalPlaces($this->input('product_id')),
        ];
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function movementMetadataRules(): array
    {
        return [
            'reference' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
