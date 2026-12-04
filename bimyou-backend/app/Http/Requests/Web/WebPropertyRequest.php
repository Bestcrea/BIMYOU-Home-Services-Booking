<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\Property\PropertyRequest;

/**
 * Website form: the price is typed in major units ("1 250,50").
 */
abstract class WebPropertyRequest extends PropertyRequest
{
    protected function prepareForValidation(): void
    {
        $price = $this->input('price');

        if (is_string($price)) {
            $this->merge(['price' => str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($price))]);
        }
    }

    protected function priceRules(): array
    {
        return ['required', 'numeric', 'min:1', 'max:99999999'];
    }

    protected function toMinorUnits(mixed $price): int
    {
        return (int) round(((float) $price) * 100);
    }
}
