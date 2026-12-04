<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Slider
 */
class SliderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'image_url' => Storage::disk(config('bimyou.uploads_disk'))->url($this->image_path),
            'link_url' => $this->link_url,
            'sort_order' => $this->sort_order,
        ];
    }
}
