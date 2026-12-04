<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PortfolioImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PortfolioImage
 */
class PortfolioImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'caption' => $this->caption,
            'sort_order' => $this->sort_order,
        ];
    }
}
