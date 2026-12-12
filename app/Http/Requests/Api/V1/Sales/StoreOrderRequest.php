<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Models\Product;
use App\Rules\QuantityDecimalPlaces;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('is_active', true),
            ],

            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where('is_active', true),
            ],

            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*' => [
                'required',
                'array:product_id,quantity',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d{1,16}(?:\.\d{1,4})?$/',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items');

            if (! is_array($items)) {
                return;
            }

            $validItems = [];
            $productIds = [];

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $productAttribute = "items.{$index}.product_id";
                $quantityAttribute = "items.{$index}.quantity";

                if (
                    $validator->errors()->has("items.{$index}")
                    || $validator->errors()->has($productAttribute)
                    || $validator->errors()->has($quantityAttribute)
                    || ! array_key_exists('quantity', $item)
                ) {
                    continue;
                }

                $productId = $item['product_id'] ?? null;

                if (
                    ! is_int($productId)
                    && (
                        ! is_string($productId)
                        || filter_var($productId, FILTER_VALIDATE_INT) === false
                    )
                ) {
                    continue;
                }

                $productId = (int) $productId;

                $validItems[$index] = $item;
                $productIds[] = $productId;
            }

            if ($productIds === []) {
                return;
            }

            $products = Product::query()
                ->with('unit:id,decimal_places')
                ->whereIn('id', array_unique($productIds))
                ->get()
                ->keyBy('id');

            foreach ($validItems as $index => $item) {
                $product = $products->get((int) $item['product_id']);

                if (! $product) {
                    continue;
                }

                new QuantityDecimalPlaces($product)->validate(
                    "items.{$index}.quantity",
                    $item['quantity'],
                    function (string $message) use ($validator, $index): void {
                        $validator->errors()->add(
                            "items.{$index}.quantity",
                            $message,
                        );
                    },
                );
            }
        });
    }
}
