<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterAgentRequest;
use App\Http\Requests\Api\V1\Auth\RegisterClientRequest;
use App\Http\Requests\Api\V1\Auth\RegisterTradespersonRequest;
use App\Http\Requests\Api\V1\Auth\ResendOtpRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Auth\VerifyOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyResetCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpDeliveryException;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use App\Services\RegistrationService;
use App\Services\SessionAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly PasswordResetService $passwordReset,
        private readonly RegistrationService $registration,
        private readonly SessionAuthService $sessionAuth,
    ) {}

    public function registerClient(RegisterClientRequest $request): JsonResponse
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

        return $this->registrationResponse($user);
    }

    public function registerTradesperson(RegisterTradespersonRequest $request): JsonResponse
    {
        $user = $this->registration->registerTradesperson(
            $request->string('name')->toString(),
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
            $this->primaryCategoryId($request),
            $request->integer('years_experience'),
            $request->contactChannel(),
            $request->input('address'),
            $request->input('city'),
            $request->input('bio'),
            $request->input('services', []) ?? [],
        );

        return $this->registrationResponse($user);
    }

    public function registerAgent(RegisterAgentRequest $request): JsonResponse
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
            $request->filled('lat') ? (float) $request->input('lat') : null,
            $request->filled('lng') ? (float) $request->input('lng') : null,
            $request->input('whatsapp'),
            $request->input('license_number'),
            $request->integer('years_experience'),
            $request->input('bio'),
        );

        return $this->registrationResponse($user);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        abort_unless(config('bimyou.verification.required'), 404);

        $user = $this->sessionAuth->findByContact($request->input('email'), $request->input('phone'));

        $this->otp->verify($user, $request->string('code')->toString());
        $user->markContactVerified($request->contactChannel());

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => __('api.verification_successful'),
            'token' => $token,
            'token_type' => 'Bearer',
            'data' => new UserResource($user->loadAuthProfile()),
        ]);
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        abort_unless(config('bimyou.verification.required'), 404);

        $user = $this->sessionAuth->findByContact($request->input('email'), $request->input('phone'));
        $this->otp->send($user, $request->contactChannel());

        return response()->json([
            'message' => __('api.verification_code_sent'),
            'status' => 'pending_verification',
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->sessionAuth->validateCredentials(
            $request->input('email'),
            $request->input('phone'),
            $request->string('password')->toString(),
        );

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => __('api.login_successful'),
            'token' => $token,
            'token_type' => 'Bearer',
            'data' => new UserResource($user->loadAuthProfile()),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'data' => new UserResource($user->loadAuthProfile()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($user === null || $token === null) {
            abort(401);
        }

        $token->delete();

        return response()->json([
            'message' => __('api.logged_out'),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        // Same answer for every contact: if the channel cannot deliver at all
        // (e-mail not enabled yet), say so honestly instead of "code sent".
        $this->passwordReset->assertDeliverable($request->identifier());

        $user = User::findByContact($request->input('email'), $request->input('phone'));

        if ($user instanceof User) {
            try {
                $this->passwordReset->send($user, $request->identifier());
            } catch (OtpDeliveryException $e) {
                // Same response as an unknown account: never reveal which contacts exist.
                report($e);
            }
        }

        return response()->json([
            'message' => __('api.reset_code_sent'),
        ]);
    }

    /**
     * Step 2 of the reset: checks the e-mailed code and returns a one-time
     * reset token. A wrong code and an unknown contact look exactly alike.
     */
    public function verifyResetCode(VerifyResetCodeRequest $request): JsonResponse
    {
        $resetToken = $this->passwordReset->verify($request->identifier(), $request->string('code')->toString());

        return response()->json([
            'message' => __('api.reset_code_verified'),
            'reset_token' => $resetToken,
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $user = User::findByContact($request->input('email'), $request->input('phone'));

        if (! $user instanceof User) {
            // Same answer as a wrong code: never reveal which contacts have an account.
            throw ValidationException::withMessages(['token' => [__('api.reset_token_invalid')]]);
        }

        $this->passwordReset->reset(
            $user,
            $request->identifier(),
            $request->proof(),
            $request->string('password')->toString(),
        );

        return response()->json([
            'message' => __('api.password_reset_done'),
        ]);
    }

    private function primaryCategoryId(RegisterTradespersonRequest $request): int
    {
        if ($request->filled('category_id')) {
            return $request->integer('category_id');
        }

        return (int) $request->input('services.0.category_id');
    }

    /**
     * Without verification (the default) the account is usable at once: the
     * response carries a token exactly like a sign-in. With verification on,
     * the account waits for its code.
     */
    private function registrationResponse(User $user): JsonResponse
    {
        if (config('bimyou.verification.required')) {
            return $this->pendingVerificationResponse($user);
        }

        return response()->json([
            'message' => __('api.registration_successful'),
            'token' => $user->createToken('mobile')->plainTextToken,
            'token_type' => 'Bearer',
            'data' => new UserResource($user->loadAuthProfile()),
        ], 201);
    }

    private function pendingVerificationResponse(User $user): JsonResponse
    {
        return response()->json([
            'message' => __('api.registration_pending'),
            'status' => 'pending_verification',
            'data' => new UserResource($user),
        ], 201);
    }
}
