<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DeleteAccountRequest;
use App\Http\Requests\Api\V1\UpdatePasswordRequest;
use App\Models\Booking;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AccountController extends Controller
{
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('api.current_password_incorrect')],
            ]);
        }

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        // Revoke every other session's token; the caller keeps using their
        // current token to avoid logging themselves out mid-request.
        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;
        $user->tokens()
            ->when($currentTokenId !== null, fn ($query) => $query->where('id', '!=', $currentTokenId))
            ->delete();

        return response()->json(['message' => __('api.password_updated')]);
    }

    /**
     * In-app account deletion (required by the App Store / Google Play).
     *
     * The account is anonymised rather than hard-deleted so completed bookings,
     * payments and reviews keep their integrity for the other party and for
     * accounting. Personal data and credentials are removed.
     */
    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'password' => [__('api.password_incorrect')],
            ]);
        }

        $hasOpenBookings = Booking::query()
            ->where(fn ($query) => $query->where('client_id', $user->id)->orWhere('tradesperson_id', $user->id))
            ->whereIn('status', [
                BookingStatus::Pending,
                BookingStatus::Accepted,
                BookingStatus::InProgress,
                BookingStatus::Disputed,
            ])
            ->exists();

        if ($hasOpenBookings) {
            throw ValidationException::withMessages([
                'account' => [__('api.open_bookings_block_deletion')],
            ]);
        }

        // Staff accounts are managed from the admin panel, never self-deleted via the API.
        abort_if($user->hasAnyRole(['admin', 'support', 'finance']), 403);

        $filePaths = [];
        $contacts = array_filter([$user->email, $user->phone]);
        $avatar = $user->avatar_path;

        DB::transaction(function () use ($user, $contacts, &$filePaths): void {
            $user->tokens()->delete();
            $user->otpCodes()->delete();
            $user->appNotifications()->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if ($contacts !== []) {
                DB::table('password_reset_tokens')->whereIn('email', $contacts)->delete();
            }

            $client = $user->clientProfile;

            if ($client !== null) {
                $client->forceFill([
                    'default_address' => null,
                    'default_lat' => null,
                    'default_lng' => null,
                ])->save();
            }

            $profile = $user->tradespersonProfile;

            if ($profile !== null) {
                $filePaths = $profile->documents()->pluck('file_path')->filter()->all();
                $profile->documents()->delete();
                $profile->services()->update(['is_active' => false]);
                $profile->forceFill([
                    'bio' => null,
                    'lat' => null,
                    'lng' => null,
                    'payout_details_json' => null,
                    'verification_status' => VerificationStatus::Rejected,
                ])->save();
            }

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => null,
                'phone' => null,
                'avatar_path' => null,
                'password' => Str::random(64),
                'status' => UserStatus::Suspended,
                'email_verified_at' => null,
                'phone_verified_at' => null,
                'remember_token' => null,
            ])->save();
        });

        // Files are removed only after the database change has committed.
        foreach (array_filter([...$filePaths, $avatar]) as $path) {
            foreach (array_unique([Uploads::privateDisk(), Uploads::disk()]) as $disk) {
                Storage::disk($disk)->delete($path);
            }
        }

        return response()->json(['message' => __('api.account_deleted')]);
    }
}
