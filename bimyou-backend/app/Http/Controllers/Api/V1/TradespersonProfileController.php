<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateTradespersonProfileRequest;
use App\Http\Resources\TradespersonProfileResource;
use App\Models\TradespersonProfile;
use Illuminate\Http\Request;

class TradespersonProfileController extends Controller
{
    public function show(Request $request): TradespersonProfileResource
    {
        $profile = $this->profileFor($request);

        $this->authorize('view', $profile);

        return new TradespersonProfileResource($profile->load('documents', 'services.category'));
    }

    public function update(UpdateTradespersonProfileRequest $request): TradespersonProfileResource
    {
        $profile = $this->profileFor($request);

        $this->authorize('update', $profile);

        $profile->fill($request->only([
            'bio',
            'address',
            'city',
            'years_experience',
            'service_radius_km',
            'lat',
            'lng',
        ]))->save();

        return new TradespersonProfileResource($profile->fresh(['documents', 'services.category']));
    }

    private function profileFor(Request $request): TradespersonProfile
    {
        $profile = $request->user()?->tradespersonProfile;

        abort_if($profile === null, 404, __('api.no_tradesperson_profile'));

        return $profile;
    }
}
