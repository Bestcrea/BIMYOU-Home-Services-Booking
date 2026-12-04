<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Property;

class StorePropertyRequest extends ApiPropertyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Property::class) ?? false;
    }
}
