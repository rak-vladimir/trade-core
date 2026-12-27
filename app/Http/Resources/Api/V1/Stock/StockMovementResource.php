<?php

namespace App\Http\Resources\Api\V1\Stock;

use App\Http\Resources\Api\V1\References\ProductReferenceResource;
use App\Http\Resources\Api\V1\References\WarehouseReferenceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\StockMovement
 */
class StockMovementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'type'            => $this->type,
            'quantity'        => $this->quantity,
            'quantity_before' => $this->quantity_before,
            'quantity_after'  => $this->quantity_after,
            'product'         => ProductReferenceResource::make(
                $this->whenLoaded('product'),
            ),
            'from_warehouse'  => WarehouseReferenceResource::make(
                $this->whenLoaded('fromWarehouse'),
            ),
            'to_warehouse'    => WarehouseReferenceResource::make(
                $this->whenLoaded('toWarehouse'),
            ),
            'reference'       => $this->reference,
            'comment'         => $this->comment,
            'user'            => $this->whenLoaded('user', fn() => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'created_at'      => $this->created_at,
        ];
    }
}
