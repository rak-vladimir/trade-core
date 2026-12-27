<?php

namespace App\Http\Requests\Api\V1\Stock;

use App\Rules\QuantityDecimalPlaces;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreStockInventoryAdjustmentRequest extends StoreStockMovementRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id'       => $this->productIdRules(),
            'warehouse_id'     => $this->warehouseIdRules(),
            'counted_quantity' => [
                'required',
                'regex:/\A[0-9]{1,16}(?:\.[0-9]{1,4})?\z/',
                new QuantityDecimalPlaces($this->input('product_id')),
            ],
            ...$this->movementMetadataRules(),
        ];
    }
}
