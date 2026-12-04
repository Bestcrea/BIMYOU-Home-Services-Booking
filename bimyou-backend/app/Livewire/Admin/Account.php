<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\WithFileUploads;

/**
 * The signed-in staff member's own account: professional details, avatar,
 * password and signed-in devices.
 */
class Account extends AdminComponent
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** Needed only when the e-mail address changes. */
    public string $profilePassword = '';

    public $avatar = null;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $user = $this->me();
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
    }

    // ----------------------------------------------------------------- profile

    public function saveProfile(): void
    {
        $user = $this->me();

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,30}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [], [
            'name' => __('Full name'),
            'email' => __('E-mail'),
            'phone' => __('Phone'),
        ]);

        $email = Str::lower(trim($this->email));
        $phone = trim($this->phone) === '' ? null : trim($this->phone);

        // Changing the sign-in e-mail is a sensitive step: the password must be confirmed.
        if ($email !== Str::lower((string) $user->email) && ! Hash::check($this->profilePassword, (string) $user->password)) {
            $this->addError('profilePassword', __('Enter your current password to change the e-mail address.'));

            return;
        }

        $user->forceFill(['name' => trim($this->name), 'email' => $email, 'phone' => $phone])->save();
        $this->profilePassword = '';
        $this->email = $email;

        session()->flash('status', __('Your details were updated.'));
    }

    public function saveAvatar(): void
    {
        $this->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']], [], ['avatar' => __('Photo')]);

        $user = $this->me();
        $old = $user->avatar_path;
        $path = $this->avatar->store('avatars', Uploads::disk());

        $user->forceFill(['avatar_path' => $path])->save();

        if ($old) {
            Storage::disk(Uploads::disk())->delete($old);
        }

        $this->avatar = null;
        session()->flash('status', __('Your photo was updated.'));
    }

    public function removeAvatar(): void
    {
        $user = $this->me();

        if ($user->avatar_path) {
            Storage::disk(Uploads::disk())->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        session()->flash('status', __('Your photo was removed.'));
    }

    // ---------------------------------------------------------------- password

    public function savePassword(): void
    {
        $user = $this->me();

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', Password::min(12)->letters()->numbers(), 'different:currentPassword'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [], [
            'currentPassword' => __('Current password'),
            'newPassword' => __('New password'),
            'newPasswordConfirmation' => __('Confirm password'),
        ]);

        if (! Hash::check($this->currentPassword, (string) $user->password)) {
            $this->addError('currentPassword', __('The current password is not correct.'));

            return;
        }

        $user->forceFill(['password' => $this->newPassword, 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        $this->forgetOtherSessions($user);

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        session()->flash('status', __('Password changed. Your other devices were signed out.'));
    }

    // ---------------------------------------------------------------- sessions

    public function signOutSession(string $sessionId): void
    {
        if (! $this->sessionsAvailable() || $sessionId === session()->getId()) {
            return;
        }

        DB::table('sessions')->where('id', $sessionId)->where('user_id', $this->me()->id)->delete();
        session()->flash('status', __('That device was signed out.'));
    }

    public function signOutOtherSessions(): void
    {
        $user = $this->me();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        $this->forgetOtherSessions($user);

        session()->flash('status', __('Your other devices were signed out.'));
    }

    // -------------------------------------------------------------------- view

    public function render()
    {
        $user = $this->me();

        return view('livewire.admin.account', [
            'user' => $user,
            'avatarUrl' => Uploads::url($user->avatar_path),
            'roles' => $user->getRoleNames()->all(),
            'sessions' => $this->sessions(),
            'currentSessionId' => session()->getId(),
        ]);
    }

    /**
     * @return list<array{id: string, ip: ?string, device: string, last: \Illuminate\Support\Carbon}>
     */
    private function sessions(): array
    {
        if (! $this->sessionsAvailable()) {
            return [];
        }

        return DB::table('sessions')
            ->where('user_id', $this->me()->id)
            ->orderByDesc('last_activity')
            ->limit(15)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'ip' => $row->ip_address,
                'device' => $this->describe((string) $row->user_agent),
                'last' => \Illuminate\Support\Carbon::createFromTimestamp((int) $row->last_activity),
            ])
            ->all();
    }

    private function sessionsAvailable(): bool
    {
        return config('session.driver') === 'database' && Schema::hasTable('sessions');
    }

    private function forgetOtherSessions(User $user): void
    {
        if ($this->sessionsAvailable()) {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
        }
    }

    private function describe(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => __('Browser'),
        };
        $system = match (true) {
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '',
        };

        return trim($browser.($system !== '' ? ' · '.$system : ''));
    }

    private function me(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
