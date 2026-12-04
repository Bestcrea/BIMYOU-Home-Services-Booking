<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfferResource;
use App\Http\Resources\SliderResource;
use App\Models\Offer;
use App\Models\Slider;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MarketingController extends Controller
{
    public function sliders(): AnonymousResourceCollection
    {
        $sliders = Slider::query()->active()->orderBy('sort_order')->get();

        return SliderResource::collection($sliders);
    }

    public function offers(): AnonymousResourceCollection
    {
        $offers = Offer::query()->active()->with('category')->latest()->get();

        return OfferResource::collection($offers);
    }
}
