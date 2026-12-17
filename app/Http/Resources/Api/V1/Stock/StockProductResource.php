<?php

namespace App\Http\Resources\Api\V1\Stock;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Product
 */
class StockProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'sku'     => $this->sku,
            'name'    => $this->name,
            'unit_id' => $this->unit_id,
            'unit'    => StockUnitResource::make(
                $this->whenLoaded('unit'),
            ),
        ];
    }
}
