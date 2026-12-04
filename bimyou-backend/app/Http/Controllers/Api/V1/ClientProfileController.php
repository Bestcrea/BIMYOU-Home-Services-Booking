<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateClientProfileRequest;
use App\Http\Resources\ClientProfileResource;
use App\Models\ClientProfile;
use Illuminate\Http\Request;

class ClientProfileController extends Controller
{
    public function show(Request $request): ClientProfileResource
    {
        $profile = $this->profileFor($request);

        $this->authorize('view', $profile);

        return new ClientProfileResource($profile);
    }

    public function update(UpdateClientProfileRequest $request): ClientProfileResource
    {
        $profile = $this->profileFor($request);

        $this->authorize('update', $profile);

        $profile->fill($request->only([
            'default_address',
            'default_city',
            'default_lat',
            'default_lng',
        ]))->save();

        return new ClientProfileResource($profile->fresh());
    }

    private function profileFor(Request $request): ClientProfile
    {
        $profile = $request->user()?->clientProfile;

        abort_if($profile === null, 404, __('api.no_client_profile'));

        return $profile;
    }
}
