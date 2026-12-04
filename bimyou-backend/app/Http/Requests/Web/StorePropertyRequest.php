<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Models\Property;

class StorePropertyRequest extends WebPropertyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Property::class) ?? false;
    }
}
