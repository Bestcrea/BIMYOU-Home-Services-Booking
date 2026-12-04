@php
    $initial = mb_strtoupper(mb_substr((string) $user->name, 0, 1));
    $roleNames = collect($roles)->map(fn ($r) => match ($r) {
        'admin' => __('Administrator'),
        'finance' => __('Finance'),
        'support' => __('Support'),
        default => $r,
    })->implode(', ');
    $access = [
        'admin' => __('Everything: users, content, bookings, payouts, roles and settings.'),
        'support' => __('Verification, users, bookings, reviews, properties and messages.'),
        'finance' => __('Bookings, payouts and reports.'),
    ];
@endphp
<div class="ap">
    <div class="ap-head">
        <div>
            <h2 class="ap-h">{{ __('My account') }}</h2>
            <p class="ap-sub">{{ __('Your professional details, password and signed-in devices.') }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="ap-note" role="status">{{ session('status') }}</div>
    @endif

    <div class="ap-grid ap-g2" style="align-items: start">
        <div class="ap-grid" style="gap: 1rem">
            {{-- Professional details --}}
            <form class="ap-card" wire:submit="saveProfile">
                <h3>{{ __('Professional details') }}</h3>
                <p class="ap-sub">{{ __('Shown in the admin header and used to sign in.') }}</p>
                <div class="ap-form">
                    <div class="ap-field ap-wide">
                        <label for="a-name">{{ __('Full name') }}</label>
                        <input id="a-name" type="text" wire:model="name" class="ap-input" autocomplete="name">
                        @error('name')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="a-email">{{ __('E-mail') }}</label>
                        <input id="a-email" type="email" wire:model="email" class="ap-input" autocomplete="email" dir="ltr">
                        @error('email')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="a-phone">{{ __('Phone') }}</label>
                        <input id="a-phone" type="text" wire:model="phone" class="ap-input" autocomplete="tel" dir="ltr" placeholder="+2126…">
                        @error('phone')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field ap-wide">
                        <label for="a-ppw">{{ __('Current password') }}</label>
                        <x-password-input id="a-ppw" wire:model="profilePassword" class="ap-input" autocomplete="current-password"/>
                        <span class="ap-hint">{{ __('Only needed when you change the e-mail address.') }}</span>
                        @error('profilePassword')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ap-modal-foot">
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="saveProfile">{{ __('Save') }}</button>
                </div>
            </form>

            {{-- Photo --}}
            <form class="ap-card" wire:submit="saveAvatar">
                <h3>{{ __('Photo') }}</h3>
                <p class="ap-sub">{{ __('JPG, PNG or WebP, 2 MB at most.') }}</p>
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap">
                    <span class="ad-avatar" style="width: 4rem; height: 4rem; font-size: 1.5rem">
                        @if ($avatar && method_exists($avatar, 'temporaryUrl') && method_exists($avatar, 'isPreviewable') && $avatar->isPreviewable())
                            <img src="{{ $avatar->temporaryUrl() }}" alt="">
                        @elseif ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="">
                        @else
                            {{ $initial }}
                        @endif
                    </span>
                    <div class="ap-field" style="flex: 1 1 14rem">
                        <input id="a-avatar" type="file" wire:model="avatar" accept="image/png,image/jpeg,image/webp" class="ap-input" aria-label="{{ __('Photo') }}">
                        @error('avatar')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ap-modal-foot">
                    @if ($avatarUrl)
                        <button type="button" wire:click="removeAvatar" wire:confirm="{{ __('Remove your photo?') }}" class="ap-btn ap-danger">{{ __('Remove') }}</button>
                    @endif
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="saveAvatar,avatar">{{ __('Save photo') }}</button>
                </div>
            </form>

            {{-- Password --}}
            <form class="ap-card" wire:submit="savePassword">
                <h3>{{ __('Security') }}</h3>
                <p class="ap-sub">{{ __('Change your password. Your other devices are signed out afterwards.') }}</p>
                <div class="ap-form">
                    <div class="ap-field ap-wide">
                        <label for="a-cur">{{ __('Current password') }}</label>
                        <x-password-input id="a-cur" wire:model="currentPassword" class="ap-input" autocomplete="current-password"/>
                        @error('currentPassword')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="a-new">{{ __('New password') }}</label>
                        <x-password-input id="a-new" wire:model="newPassword" class="ap-input" autocomplete="new-password"/>
                        <span class="ap-hint">{{ __('At least 12 characters, with letters and numbers.') }}</span>
                        @error('newPassword')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="a-conf">{{ __('Confirm password') }}</label>
                        <x-password-input id="a-conf" wire:model="newPasswordConfirmation" class="ap-input" autocomplete="new-password"/>
                        @error('newPasswordConfirmation')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ap-modal-foot">
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="savePassword">{{ __('Change password') }}</button>
                </div>
            </form>
        </div>

        <div class="ap-grid" style="gap: 1rem">
            {{-- Access --}}
            <div class="ap-card">
                <h3>{{ __('Your access') }}</h3>
                <p class="ap-sub">{{ __('Permissions are set by an administrator under Roles.') }}</p>
                <p style="margin: 0 0 .6rem"><span class="ap-pill ap-pill-info">{{ $roleNames !== '' ? $roleNames : '—' }}</span></p>
                @foreach ($roles as $role)
                    @if (isset($access[$role]))
                        <p class="ap-muted" style="margin: 0 0 .4rem; font-size: .88rem">{{ $access[$role] }}</p>
                    @endif
                @endforeach
                <p class="ap-hint" style="margin-top: .8rem">{{ __('Member since :date', ['date' => $user->created_at?->format('d/m/Y')]) }}</p>
            </div>

            {{-- Devices --}}
            <div class="ap-card">
                <h3>{{ __('Signed-in devices') }}</h3>
                <p class="ap-sub">{{ __('Browsers where your account is currently signed in.') }}</p>
                @forelse ($sessions as $session)
                    <div wire:key="ses-{{ $session['id'] }}" style="display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .65rem 0; border-top: 1px solid var(--ad-border)">
                        <div style="min-width: 0">
                            <strong>{{ $session['device'] }}</strong>
                            @if ($session['id'] === $currentSessionId)<span class="ap-pill ap-pill-ok" style="margin-inline-start: .4rem">{{ __('This device') }}</span>@endif
                            <div class="ap-hint"><span dir="ltr">{{ $session['ip'] ?? '—' }}</span> · {{ $session['last']->diffForHumans() }}</div>
                        </div>
                        @if ($session['id'] !== $currentSessionId)
                            <button type="button" wire:click="signOutSession('{{ $session['id'] }}')" wire:confirm="{{ __('Sign out this device?') }}" class="ap-btn ap-danger ap-sm">{{ __('Sign out') }}</button>
                        @endif
                    </div>
                @empty
                    <p class="ap-muted">{{ __('No other device information is available.') }}</p>
                @endforelse
                <div class="ap-modal-foot">
                    <button type="button" wire:click="signOutOtherSessions" wire:confirm="{{ __('Sign out of every other device?') }}" class="ap-btn ap-danger">{{ __('Sign out of other devices') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
