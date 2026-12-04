<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Property;

class UpdatePropertyRequest extends ApiPropertyRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property && ($this->user()?->can('update', $property) ?? false);
    }

    protected function currentProperty(): ?Property
    {
        $property = $this->route('property');

        return $property instanceof Property ? $property : null;
    }
}
