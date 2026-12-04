<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Enums\UserRole;
use App\Models\ServiceCategory;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

/**
 * "My spaces": one account can be a client, a professional and a real-estate
 * agent. The person switches between them here, or adds a missing one — never
 * by creating a second account.
 */
class SpaceController extends BaseController
{
    public function __construct(private readonly RoleService $roles) {}

    public function show(): View
    {
        $user = $this->me();
        $user->loadAuthProfile();

        return view('account.spaces', [
            'user' => $user,
            'owned' => $user->availableRoles(),
            'categories' => ServiceCategory::query()->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, UserRole::workRoles()))]]);

        $this->roles->switchTo($this->me(), UserRole::from($data['role']));

        return redirect()->route('dashboard')->with('status', __('You are now in your :space space.', ['space' => $this->label(UserRole::from($data['role']))]));
    }

    public function enable(Request $request, string $role): RedirectResponse
    {
        $user = $this->me();
        $target = UserRole::tryFrom($role);
        abort_unless($target !== null && in_array($target, UserRole::workRoles(), true), 404);

        match ($target) {
            UserRole::Client => $this->roles->enableClient($user, $request->validate([
                'address' => ['nullable', 'string', 'max:500'], 'city' => ['nullable', 'string', 'max:120'],
            ])),
            UserRole::Tradesperson => $this->roles->enableTradesperson($user, $request->validate([
                'category_id' => ['required', 'integer', 'exists:service_categories,id'],
                'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
                'address' => ['required', 'string', 'max:500'],
                'city' => ['required', 'string', 'max:120'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ])),
            UserRole::Agent => $this->roles->enableAgent($user, $request->validate([
                'agency_name' => ['nullable', 'string', 'max:160'],
                'whatsapp' => ['nullable', 'string', 'max:40'],
                'license_number' => ['nullable', 'string', 'max:80'],
                'address' => ['required', 'string', 'max:500'],
                'city' => ['required', 'string', 'max:120'],
                'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ])),
            default => abort(404),
        };

        $this->roles->switchTo($user->refresh(), $target);

        return redirect()->route('dashboard')->with('status', __('Your :space space is ready.', ['space' => $this->label($target)]));
    }

    private function label(UserRole $role): string
    {
        return match ($role) {
            UserRole::Tradesperson => __('professional'),
            UserRole::Agent => __('real estate agent'),
            default => __('client'),
        };
    }
}
