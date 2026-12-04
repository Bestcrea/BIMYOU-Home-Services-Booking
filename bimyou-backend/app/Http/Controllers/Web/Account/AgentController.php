<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Models\AgentReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The real-estate agent's own pages of the website dashboard (listings and
 * visit requests live in Provider\PropertyController, shared with professionals).
 */
class AgentController extends BaseController
{
    public function profile(): View
    {
        $user = $this->agent();

        return view('account.agent.profile', ['profile' => $user->agentProfile]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->agent();

        $data = $request->validate([
            'agency_name' => ['nullable', 'string', 'max:160'],
            'license_number' => ['nullable', 'string', 'max:80'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'agency_name' => __('Agency name'), 'license_number' => __('Licence number'), 'whatsapp' => __('WhatsApp number'),
            'years_experience' => __('Years of experience'), 'address' => __('Address'), 'city' => __('City'), 'bio' => __('Presentation'),
        ]);

        $data['years_experience'] = (int) ($data['years_experience'] ?? 0);

        $user->agentProfile()->updateOrCreate(['user_id' => $user->id], $data);

        return redirect()->route('dash.agent.profile')->with('status', __('Profile updated.'));
    }

    public function reviews(): View
    {
        $user = $this->agent();

        return view('account.agent.reviews', [
            'reviews' => AgentReview::query()->where('agent_id', $user->id)->with('client:id,name')->latest()->paginate(15),
        ]);
    }
}
