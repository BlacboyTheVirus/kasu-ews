<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidJsonFeatures implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($decoded)) {
                $fail('The input must be a valid JSON array.');

                return;
            }

            if (empty($decoded)) {
                $fail('The array cannot be empty.');

                return;
            }

            // Check if it's a simple array (numeric indices)
            if (array_keys($decoded) !== range(0, count($decoded) - 1)) {
                $fail('Please provide a simple array format, not an object. Example: ["value1", "value2", 123]');

                return;
            }

            // Ensure all values are scalar (string, number, boolean, null)
            foreach ($decoded as $index => $val) {
                if (! is_scalar($val) && ! is_null($val)) {
                    $fail("The value at index {$index} must be a string, number, boolean, or null.");

                    return;
                }
            }
        } catch (\JsonException $e) {
            $fail('Invalid JSON format: '.$e->getMessage());
        }
    }
}
