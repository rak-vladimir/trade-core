<?php

namespace App\Http\Resources\Api\V1\Stock;

use App\Http\Resources\Api\V1\References\ProductReferenceResource;
use App\Http\Resources\Api\V1\References\WarehouseReferenceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Stock
 */
class StockResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'warehouse'  => WarehouseReferenceResource::make(
                $this->whenLoaded('warehouse'),
            ),
            'product'    => ProductReferenceResource::make(
                $this->whenLoaded('product'),
            ),
            'quantity'   => $this->quantity,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
