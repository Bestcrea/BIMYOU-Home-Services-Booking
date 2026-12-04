<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Account deletion from the back office (staff delete a client or professional).
 * It follows the same rules as the in-app deletion (AccountController::destroy).
 *
 * The account is anonymised rather than hard-deleted so completed bookings,
 * payments and reviews keep their integrity for the other party and for
 * accounting. Personal data and credentials are removed.
 */
class AccountDeletionService
{
    public function hasOpenBookings(User $user): bool
    {
        return Booking::query()
            ->where(fn ($query) => $query->where('client_id', $user->id)->orWhere('tradesperson_id', $user->id))
            ->whereIn('status', [
                BookingStatus::Pending,
                BookingStatus::Accepted,
                BookingStatus::InProgress,
                BookingStatus::Disputed,
            ])
            ->exists();
    }

    /**
     * True when the account is tied to bookings, reviews, disputes, listings or
     * messages. Such accounts are only anonymised so that nobody else loses records.
     */
    public function hasHistory(User $user): bool
    {
        $checks = [
            ['bookings', 'client_id'],
            ['bookings', 'tradesperson_id'],
            ['reviews', 'client_id'],
            ['reviews', 'tradesperson_id'],
            ['disputes', 'raised_by'],
            ['messages', 'sender_id'],
            ['properties', 'user_id'],
        ];

        foreach ($checks as [$table, $column]) {
            if (Schema::hasTable($table) && DB::table($table)->where($column, $user->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Delete an account for good when it has no history, otherwise anonymise it.
     *
     * @return 'removed'|'anonymised'
     */
    public function remove(User $user): string
    {
        $userId = $user->id;
        $history = $this->hasHistory($user);

        $this->anonymise($user);

        if ($history) {
            return 'anonymised';
        }

        try {
            User::query()->whereKey($userId)->delete();
        } catch (QueryException) {
            return 'anonymised';
        }

        return 'removed';
    }

    /**
     * Whether the row is an already anonymised ("Deleted user") account.
     */
    public static function isAnonymised(User $user): bool
    {
        return $user->email === null && $user->phone === null && $user->name === 'Deleted user';
    }

    public function isStaff(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'support', 'finance']);
    }

    public function anonymise(User $user): void
    {
        $filePaths = [];
        $contacts = array_filter([$user->email, $user->phone]);
        $avatar = $user->avatar_path;

        DB::transaction(function () use ($user, $contacts, &$filePaths): void {
            $user->tokens()->delete();
            $user->otpCodes()->delete();
            $user->appNotifications()->delete();
            DB::table('favorite_tradespeople')->where('client_id', $user->id)->delete();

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
                $filePaths = [...$filePaths, ...$profile->portfolioImages()->pluck('path')->filter()->all()];
                $profile->portfolioImages()->delete();
                $filePaths = [...$filePaths, ...$profile->services()->pluck('cover_path')->filter()->all()];
                $profile->services()->update(['is_active' => false, 'cover_path' => null]);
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
    }
}
