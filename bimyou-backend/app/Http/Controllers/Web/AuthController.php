<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterAgentRequest;
use App\Http\Requests\Api\V1\Auth\RegisterClientRequest;
use App\Http\Requests\Api\V1\Auth\RegisterTradespersonRequest;
use App\Http\Requests\Api\V1\Auth\ResendOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyOtpRequest;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\OtpService;
use App\Services\RegistrationService;
use App\Services\SessionAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registration,
        private readonly SessionAuthService $sessionAuth,
        private readonly OtpService $otp,
    ) {}

    public function showLogin(): View
    {
        return view('public.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $this->sessionAuth->authenticate(
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
        );

        return redirect()->intended(route('dashboard'));
    }

    public function showRegisterChoice(): View
    {
        return view('public.auth.register-choice');
    }

    public function showRegisterClient(): View
    {
        return view('public.auth.register-client');
    }

    public function registerClient(RegisterClientRequest $request): RedirectResponse
    {
        $user = $this->registration->registerClient(
            $request->string('name')->toString(),
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
            $request->contactChannel(),
            $request->input('address'),
            $request->input('city'),
            $request->privacyConsentAt(),
        );

        return $this->afterRegistration($user, $request->contactChannel());
    }

    public function showRegisterTradesperson(): View
    {
        $categories = ServiceCategory::query()->whereNull('parent_id')->orderBy('name')->get();

        return view('public.auth.register-tradesperson', compact('categories'));
    }

    public function registerTradesperson(RegisterTradespersonRequest $request): RedirectResponse
    {
        $user = $this->registration->registerTradesperson(
            $request->string('name')->toString(),
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
            $request->integer('category_id'),
            $request->integer('years_experience'),
            $request->contactChannel(),
            $request->input('address'),
            $request->input('city'),
        );

        return $this->afterRegistration($user, $request->contactChannel());
    }

    public function showRegisterAgent(): View
    {
        return view('public.auth.register-agent');
    }

    public function registerAgent(RegisterAgentRequest $request): RedirectResponse
    {
        $user = $this->registration->registerAgent(
            $request->string('name')->toString(),
            $request->input('agency_name'),
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
            $request->contactChannel(),
            $request->input('address'),
            $request->input('city'),
            null,
            null,
            $request->input('whatsapp'),
            $request->input('license_number'),
            $request->integer('years_experience'),
            $request->input('bio'),
        );

        return $this->afterRegistration($user, $request->contactChannel());
    }

    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pending_verification')) {
            return redirect()->route('login');
        }

        return view('public.auth.verify-otp', [
            'pending' => $request->session()->get('pending_verification'),
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request): RedirectResponse
    {
        $user = $this->sessionAuth->findByContact($request->input('email'), $request->input('phone'));

        $this->sessionAuth->verifyAndLogin(
            $user,
            $request->string('code')->toString(),
            $request->contactChannel(),
        );

        $request->session()->forget('pending_verification');

        return redirect()->route('dashboard')->with('status', __('api.web_welcome'));
    }

    public function resendOtp(ResendOtpRequest $request): RedirectResponse
    {
        $user = $this->sessionAuth->findByContact($request->input('email'), $request->input('phone'));
        $this->otp->send($user, $request->contactChannel());

        return back()->with('status', __('api.verification_code_sent'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->sessionAuth->logout();

        return redirect()->route('home');
    }

    /**
     * By default there is no confirmation code: the new account is signed in
     * straight away and lands on its dashboard. Only when verification is
     * switched on does the visitor go to the code screen.
     */
    private function afterRegistration(User $user, string $channel): RedirectResponse
    {
        if (! config('bimyou.verification.required')) {
            $this->sessionAuth->login($user);

            return redirect()->route('dashboard')->with('status', __('api.web_welcome'));
        }

        session([
            'pending_verification' => [
                'email' => $user->email,
                'phone' => $user->phone,
                'channel' => $channel,
            ],
        ]);

        return redirect()->route('verify-otp.show')
            ->with('status', __($channel === 'phone' ? 'api.web_check_phone' : 'api.web_check_email'));
    }
}
