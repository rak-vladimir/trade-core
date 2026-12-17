<?php

namespace App\Rules;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class QuantityDecimalPlaces implements ValidationRule
{
    public function __construct(
        private readonly Product|int|string|null $product,
    ) {}

    /**
     * @param Closure(string, ?string=): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return;
        }

        $product = $this->resolveProduct();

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

    private function resolveProduct(): ?Product
    {
        if ($this->product instanceof Product) {
            return $this->product->loadMissing('unit:id,decimal_places');
        }

        if (
            !is_int($this->product)
            && (
                !is_string($this->product)
                || filter_var($this->product, FILTER_VALIDATE_INT) === false
            )
        ) {
            return null;
        }

        return Product::query()
            ->with('unit:id,decimal_places')
            ->find((int)$this->product);
    }
}
