<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Enums\ContactMessageStatus;
use App\Enums\UserRole;
use App\Http\Requests\Api\V1\UpdatePasswordRequest;
use App\Models\ContactMessage;
use App\Models\Notification;
use App\Services\AccountDeletionService;
use App\Services\SessionAuthService;
use App\Services\SessionRevocationService;
use App\Support\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pages shared by clients and professionals: notifications, support, help and settings.
 */
class CommonController extends BaseController
{
    /* -------------------------------------------------------- notifications */

    public function notifications(Request $request): View
    {
        $user = $this->me();

        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $user->appNotifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        return view('account.notifications', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'unread' => $user->appNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function readNotification(Notification $notification): RedirectResponse
    {
        $user = $this->me();
        abort_unless($notification->user_id === $user->id, 404);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return back();
    }

    public function readAllNotifications(): RedirectResponse
    {
        $this->me()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', __('All notifications are marked as read.'));
    }

    public function deleteNotification(Notification $notification): RedirectResponse
    {
        $user = $this->me();
        abort_unless($notification->user_id === $user->id, 404);

        $notification->delete();

        return back();
    }

    /** Reviews: written by a client, received by a professional (one URL, two views). */
    public function reviews(): View
    {
        $user = $this->me();

        return match ($user->role) {
            UserRole::Client => app(ClientController::class)->reviews(),
            UserRole::Tradesperson => app(ProController::class)->reviews(),
            default => abort(403),
        };
    }

    /* -------------------------------------------------------------- support */

    public function support(): View
    {
        $user = $this->me();

        $history = ContactMessage::query()
            ->when(
                $user->email !== null,
                fn ($q) => $q->where('email', $user->email),
                fn ($q) => $q->whereRaw('1 = 0'),
            )
            ->latest()
            ->limit(20)
            ->get();

        return view('account.support', ['user' => $user, 'history' => $history]);
    }

    public function sendSupport(Request $request): RedirectResponse
    {
        $user = $this->me();

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [], ['subject' => __('Subject'), 'message' => __('Message')]);

        ContactMessage::query()->create([
            'name' => (string) $user->name,
            'email' => (string) ($user->email ?? ($user->phone ? 'user'.$user->id.'@no-email.bimyou.ma' : 'user'.$user->id.'@no-email.bimyou.ma')),
            'phone' => $user->phone,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'locale' => app()->getLocale(),
        ]);

        return redirect()->route('dash.support')->with('status', __('Thank you! Your message has been sent. We will get back to you soon.'));
    }

    /* ----------------------------------------------------------------- help */

    public function help(): View
    {
        $this->me();

        return view('account.help', ['groups' => Faq::groups()]);
    }

    /* ------------------------------------------------------------- settings */

    public function settings(): View
    {
        $user = $this->me();

        return view('account.settings', [
            'user' => $user,
            'clientProfile' => $user->role === UserRole::Client ? $user->clientProfile : null,
            'cities' => \App\Support\PublicSite::cities(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $this->me();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{6,40}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ];

        if ($user->role === UserRole::Client) {
            $rules['default_city'] = ['nullable', 'string', 'max:120'];
            $rules['default_address'] = ['nullable', 'string', 'max:500'];
        }

        $data = $request->validate($rules, [], [
            'name' => __('Name'), 'phone' => __('Phone'), 'default_city' => __('City'), 'default_address' => __('Address'),
        ]);

        $user->forceFill(['name' => $data['name'], 'phone' => $data['phone'] ?: null])->save();

        if ($user->role === UserRole::Client) {
            $user->clientProfile()->updateOrCreate(['user_id' => $user->id], [
                'default_city' => $data['default_city'] ?? null,
                'default_address' => $data['default_address'] ?? null,
            ]);
        }

        return back()->with('status', __('Your settings were saved.'));
    }

    public function updatePassword(UpdatePasswordRequest $request, SessionAuthService $sessionAuth, SessionRevocationService $sessions): RedirectResponse
    {
        $user = $this->me();

        if (! Hash::check($request->string('current_password')->toString(), (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('api.current_password_incorrect')],
            ]);
        }

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        $sessions->revokeOthers($user, $request->session()->getId());
        $sessionAuth->login($user);

        return redirect()->route('dash.settings')->with('status', __('api.password_updated'));
    }

    public function destroy(Request $request, AccountDeletionService $deletion, SessionAuthService $sessionAuth): RedirectResponse
    {
        $user = $this->me();
        abort_if($deletion->isStaff($user), 403);

        $request->validate(['delete_password' => ['required', 'string']], [], ['delete_password' => __('Password')]);

        if (! Hash::check((string) $request->input('delete_password'), (string) $user->password)) {
            throw ValidationException::withMessages(['delete_password' => [__('api.current_password_incorrect')]]);
        }

        if ($deletion->hasOpenBookings($user)) {
            throw ValidationException::withMessages([
                'delete_password' => [__('Finish or cancel your open bookings before deleting your account.')],
            ]);
        }

        $sessionAuth->logout();
        $deletion->remove($user);

        return redirect()->route('home')->with('status', __('Your account was deleted.'));
    }
}
