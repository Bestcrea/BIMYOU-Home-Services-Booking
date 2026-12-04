<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdatePasswordRequest;
use App\Models\User;
use App\Services\SessionAuthService;
use App\Services\SessionRevocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Account page for signed-in web users: their details and a password change.
 * Account deletion is not offered on the web.
 */
class AccountController extends Controller
{
    public function __construct(
        private readonly SessionAuthService $sessionAuth,
        private readonly SessionRevocationService $sessions,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('public.account.show', [
            'user' => $user,
            'isStaff' => $user->hasAnyRole(['admin', 'support', 'finance']),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('api.current_password_incorrect')],
            ]);
        }

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        // Same rule as the API: every other session is revoked, the caller stays signed in.
        $this->sessions->revokeOthers($user, $request->session()->getId());
        $this->sessionAuth->login($user);

        return redirect()->route('account')->with('status', __('api.password_updated'));
    }
}
