<?php

namespace App\Http\Requests\Api\V1\Stock;

use Illuminate\Contracts\Validation\ValidationRule;

class StoreStockTransferRequest extends StoreStockMovementRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => $this->productIdRules(),
            'from_warehouse_id' => $this->warehouseIdRules(),
            'to_warehouse_id' => [
                ...$this->warehouseIdRules(),
                'different:from_warehouse_id',
            ],
            'quantity' => $this->quantityRules(),
            ...$this->movementMetadataRules(),
        ];
    }
}
