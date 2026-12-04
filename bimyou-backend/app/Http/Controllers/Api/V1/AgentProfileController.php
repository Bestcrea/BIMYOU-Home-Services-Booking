<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgentProfileResource;
use App\Models\AgentProfile;
use Illuminate\Http\Request;

/**
 * The real-estate agent's own profile (agency, contact, location).
 */
class AgentProfileController extends Controller
{
    public function show(Request $request): AgentProfileResource
    {
        return new AgentProfileResource($this->profile($request));
    }

    public function update(Request $request): AgentProfileResource
    {
        $profile = $this->profile($request);

        $data = $request->validate([
            'agency_name' => ['nullable', 'string', 'max:160'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'license_number' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'city' => ['sometimes', 'required', 'string', 'max:120'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        if (isset($data['name'])) {
            $request->user()->forceFill(['name' => $data['name']])->save();
            unset($data['name']);
        }

        $profile->fill($data)->save();

        return new AgentProfileResource($profile->refresh());
    }

    private function profile(Request $request): AgentProfile
    {
        $profile = $request->user()?->agentProfile;
        abort_unless($profile instanceof AgentProfile, 403);

        return $profile;
    }
}
