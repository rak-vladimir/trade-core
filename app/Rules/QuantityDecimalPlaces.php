<?php

namespace App\Rules;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class QuantityDecimalPlaces implements ValidationRule
{
    public function __construct(
        private readonly int|string|null $productId,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param Closure(string, ?string=): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $product = Product::query()
            ->with('unit:id,decimal_places')
            ->find($this->productId);

        if (!$product) {
            return;
        }

        $decimalPlaces = $product->unit->decimal_places;
        $fraction = explode('.', (string)$value, 2)[1] ?? '';
        $actualPlaces = strlen(rtrim($fraction, '0'));

        if ($actualPlaces > $decimalPlaces) {
            $fail(__('validation.quantity_decimal_places', [
                'decimal_places' => $decimalPlaces,
            ]));
        }
    }
}

