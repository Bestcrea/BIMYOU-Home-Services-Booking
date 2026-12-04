<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Property\PropertyRequest;

/**
 * API: the price is an integer in minor units (centimes), like every other amount in the API.
 */
abstract class ApiPropertyRequest extends PropertyRequest
{
    protected function priceRules(): array
    {
        return ['required', 'integer', 'min:100', 'max:9999999999'];
    }

    protected function toMinorUnits(mixed $price): int
    {
        return (int) $price;
    }
}
