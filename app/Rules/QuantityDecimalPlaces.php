<?php

namespace App\Rules;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Validation\ValidationException;

class QuantityDecimalPlaces implements ValidationRule
{
    public function __construct(
        private readonly Product|int|string|null $product,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $product = $this->resolveProduct();

        if (! $product) {
            return;
        }

        $decimalPlaces = $product->unit->decimal_places;
        $fraction = explode('.', (string) $value, 2)[1] ?? '';
        $actualPlaces = strlen(rtrim($fraction, '0'));

        if ($actualPlaces > $decimalPlaces) {
            $fail(__('validation.quantity_decimal_places', [
                'decimal_places' => $decimalPlaces,
            ]));
        }
    }

    public function validateOrFail(string $attribute, mixed $value): void
    {
        $messages = [];

        $this->validate(
            $attribute,
            $value,
            static function (string $message) use (&$messages): void {
                $messages[] = $message;
            },
        );

        if ($messages !== []) {
            throw ValidationException::withMessages([
                $attribute => $messages,
            ]);
        }
    }

    private function resolveProduct(): ?Product
    {
        if ($this->product instanceof Product) {
            return $this->product->loadMissing('unit:id,decimal_places');
        }

        if (
            ! is_int($this->product)
            && (
                ! is_string($this->product)
                || filter_var($this->product, FILTER_VALIDATE_INT) === false
            )
        ) {
            return null;
        }

        return Product::query()
            ->with('unit:id,decimal_places')
            ->find((int) $this->product);
    }
}
