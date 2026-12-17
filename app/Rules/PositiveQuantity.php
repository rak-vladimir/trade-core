<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PositiveQuantity implements ValidationRule
{
    /**
     * @param Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            $fail(__('validation.numeric', ['attribute' => $attribute]));

            return;
        }

        $quantity = (string)$value;

        if (preg_match('/\A[0-9]{1,16}(?:\.[0-9]{1,4})?\z/', $quantity) !== 1) {
            $fail(__('validation.numeric', ['attribute' => $attribute]));

            return;
        }

        if (bccomp($quantity, '0', 4) <= 0) {
            $fail(__('validation.gt.numeric', [
                'attribute' => $attribute,
                'value'     => 0,
            ]));
        }
    }
}
