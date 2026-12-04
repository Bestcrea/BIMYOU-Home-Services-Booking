<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpDeliveryException;
use App\Services\PasswordResetService;
use App\Services\SessionRevocationService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Web password reset. Same backend as the API (password/forgot, password/reset):
 * PasswordResetService issues and checks the code, with its attempt cap.
 */
class PasswordResetController extends Controller
{
    /** Codes that can be requested per contact inside the window below. */
    private const SENDS_PER_WINDOW = 3;

    private const SEND_WINDOW_SECONDS = 600;

    public function __construct(
        private readonly PasswordResetService $passwordReset,
        private readonly SessionRevocationService $sessions,
    ) {}

    public function showRequest(): View
    {
        return view('public.auth.forgot-password');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $request->validate(
            ['contact' => $this->contactRules()],
            [],
            ['contact' => __('Email or phone')],
        );

        $contact = $this->normalizeContact($request->input('contact'));

        // If the channel cannot deliver at all (e-mail not enabled yet), say so
        // honestly; this never depends on the account, so it reveals nothing.
        try {
            $this->passwordReset->assertDeliverable($contact);
        } catch (OtpDeliveryException $e) {
            report($e);

            throw ValidationException::withMessages(['contact' => [__('api.otp_delivery_failed')]]);
        }

        $user = $this->findUser($contact);

        // Always the same answer, whether or not the account exists, the code
        // could be delivered, or the per-contact limit was reached.
        if ($user instanceof User && $this->mayRequestCode($contact)) {
            try {
                $this->passwordReset->send($user, $this->identifier($user, $contact));
            } catch (OtpDeliveryException $e) {
                report($e);
            }
        }

        return redirect()->route('password.reset.show')
            ->with('status', __('api.reset_code_sent'))
            ->with('password_reset_contact', $contact);
    }

    public function showReset(): View
    {
        return view('public.auth.reset-password');
    }

    /**
     * Step 2: the e-mailed code is checked on its own screen. If it is right,
     * the visitor moves on to choose the new password.
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'contact' => $this->contactRules(),
                'code' => ['required', 'string', 'max:32'],
            ],
            [],
            ['contact' => __('Email or phone')],
        );

        $contact = $this->normalizeContact($data['contact']);
        $user = $this->findUser($contact);
        // An unknown contact simply has no code on file: same error as a wrong code.
        $identifier = $user instanceof User ? $this->identifier($user, $contact) : $contact;

        try {
            $resetToken = $this->passwordReset->verify($identifier, $data['code']);
        } catch (TooManyRequestsHttpException $e) {
            throw ValidationException::withMessages(['code' => [$e->getMessage()]]);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['code' => Arr::flatten($e->errors())]);
        }

        $request->session()->put('password_reset', [
            'contact' => $contact,
            'identifier' => $identifier,
            'token' => $resetToken,
        ]);

        return redirect()->route('password.new.show')->with('status', __('api.reset_code_verified'));
    }

    /**
     * Step 3: only reachable once the code has been verified.
     */
    public function showNewPassword(Request $request): View|RedirectResponse
    {
        if (! is_array($request->session()->get('password_reset'))) {
            return redirect()->route('password.request');
        }

        return view('public.auth.new-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('password_reset');

        if (is_array($pending) && ! $request->filled('code')) {
            return $this->resetAfterVerification($request, $pending);
        }

        $data = $request->validate(
            [
                'contact' => $this->contactRules(),
                'code' => ['required', 'string', 'max:32'],
                'password' => ['required', 'string', Password::min(8), 'confirmed'],
            ],
            [],
            ['contact' => __('Email or phone')],
        );

        $contact = $this->normalizeContact($data['contact']);
        $user = $this->findUser($contact);

        if (! $user instanceof User) {
            // Same answer as a wrong code: never reveal which contacts have an account.
            throw ValidationException::withMessages(['code' => [__('api.reset_token_invalid')]]);
        }

        try {
            $this->passwordReset->reset(
                $user,
                $this->identifier($user, $contact),
                $data['code'],
                $data['password'],
            );
        } catch (TooManyRequestsHttpException $e) {
            throw ValidationException::withMessages(['code' => [$e->getMessage()]]);
        } catch (ValidationException $e) {
            // The service reports a bad or expired code on `token`; the form calls it `code`.
            throw ValidationException::withMessages(['code' => Arr::flatten($e->errors())]);
        }

        // Sign the user out of every browser and app that still holds the old password.
        $this->sessions->revokeOthers($user);

        return redirect()->route('login')->with('status', __('api.password_reset_done'));
    }

    /**
     * @param  array<string, string>  $pending
     */
    private function resetAfterVerification(Request $request, array $pending): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user = $this->findUser($pending['contact']);
        $error = null;

        if (! $user instanceof User) {
            $error = __('api.reset_token_invalid');
        } else {
            try {
                $this->passwordReset->reset($user, $pending['identifier'], $pending['token'], $data['password']);
            } catch (TooManyRequestsHttpException $e) {
                $error = $e->getMessage();
            } catch (ValidationException $e) {
                $error = Arr::first(Arr::flatten($e->errors()));
            }
        }

        $request->session()->forget('password_reset');

        if ($error !== null) {
            return redirect()->route('password.request')->withErrors(['contact' => $error]);
        }

        // Sign the user out of every browser and app that still holds the old password.
        $this->sessions->revokeOthers($user);

        return redirect()->route('login')->with('status', __('api.password_reset_done'));
    }

    /**
     * @return list<mixed>
     */
    private function contactRules(): array
    {
        return [
            'required',
            'string',
            'max:255',
            function (string $attribute, mixed $value, Closure $fail): void {
                $contact = $this->normalizeContact((string) $value);

                if (str_contains($contact, '@')) {
                    if (filter_var($contact, FILTER_VALIDATE_EMAIL) === false) {
                        $fail(__('validation.email', ['attribute' => __('Email or phone')]));
                    }
                } elseif (mb_strlen($contact) > 32) {
                    $fail(__('validation.max.string', ['attribute' => __('Email or phone'), 'max' => 32]));
                }
            },
        ];
    }

    private function normalizeContact(string $contact): string
    {
        return trim($contact);
    }

    private function findUser(string $contact): ?User
    {
        return str_contains($contact, '@')
            ? User::findByContact($contact, null)
            : User::findByContact(null, $contact);
    }

    /**
     * The contact as stored on the account, so the code is filed under the same
     * key however the visitor typed it (letter case, for instance).
     */
    private function identifier(User $user, string $contact): string
    {
        $stored = str_contains($contact, '@') ? $user->email : $user->phone;

        return filled($stored) ? (string) $stored : $contact;
    }

    private function mayRequestCode(string $contact): bool
    {
        return RateLimiter::attempt(
            'web-password-forgot:'.Str::lower($contact),
            self::SENDS_PER_WINDOW,
            fn () => true,
            self::SEND_WINDOW_SECONDS,
        );
    }
}
