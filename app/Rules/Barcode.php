<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** EAN-8, UPC-A, EAN-13 or GTIN-14, with a correct check digit. */
class Barcode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(\d{8}|\d{12,14})$/', $value)) {
            $fail('Enter the 8 to 14 digits under the barcode.');

            return;
        }

        $weightedDigitSum = 0;
        foreach (str_split(str_pad($value, 14, '0', STR_PAD_LEFT)) as $index => $digit) {
            $weightedDigitSum += (int) $digit * ($index % 2 === 0 ? 3 : 1);
        }
        if ($weightedDigitSum % 10 !== 0) {
            $fail("That barcode isn't right. Check the digits.");
        }
    }

    /** Scanners read the same code as 12 digits or as 13 with a leading zero. */
    public static function normalize(string $barcode): string
    {
        return strlen($barcode) === 12 ? "0{$barcode}" : $barcode;
    }
}
