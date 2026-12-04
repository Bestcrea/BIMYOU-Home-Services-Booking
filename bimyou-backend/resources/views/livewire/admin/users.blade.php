@php
    use App\Enums\UserStatus;
    $ic = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
@endphp
<div class="ap">
    <div class="ap-head">
        <div>
            <h2 class="ap-h">{{ __('Users') }}</h2>
            <p class="ap-sub">{{ __('Clients and professionals. Staff accounts are managed under Roles.') }}</p>
        </div>
        <div class="ap-tools">
            <button type="button" wire:click="exportCsv" class="ap-btn ap-ghost">{!! $ic('M12 4v11m0 0 4-4m-4 4-4-4M5 19h14') !!}{{ __('Export CSV') }}</button>
            <button type="button" wire:click="openImport" class="ap-btn ap-ghost">{!! $ic('M12 15V4m0 0L8 8m4-4 4 4M5 19h14') !!}{{ __('Import CSV') }}</button>
            <button type="button" wire:click="create" class="ap-btn ap-primary">{!! $ic('M12 5v14M5 12h14') !!}{{ __('Add user') }}</button>
        </div>
    </div>

    @if (session('status'))
        <div class="ap-note" role="status">{{ session('status') }}</div>
    @endif

    <div class="ap-filters">
        <input wire:model.live.debounce.300ms="search" type="search" class="ap-input ap-search" placeholder="{{ __('Search name, e-mail or phone…') }}" aria-label="{{ __('Search') }}">
        <select wire:model.live="roleFilter" class="ap-select" aria-label="{{ __('Role') }}">
            <option value="">{{ __('All roles') }}</option>
            <option value="client">{{ __('Clients') }}</option>
            <option value="tradesperson">{{ __('Professionals') }}</option>
        </select>
        <select wire:model.live="statusFilter" class="ap-select" aria-label="{{ __('Status') }}">
            <option value="">{{ __('All statuses') }}</option>
            <option value="active">{{ __('Active') }}</option>
            <option value="suspended">{{ __('Suspended') }}</option>
        </select>
    </div>

    <div class="ap-tablewrap">
        <table class="ap-table">
            <thead>
                <tr>
                    <th>{{ __('User') }}</th>
                    <th>{{ __('Phone') }}</th>
                    <th>{{ __('Role') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Joined') }}</th>
                    <th class="ap-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td>
                            <div class="ap-usercell">
                                <span class="ap-avatar-sm">{{ mb_strtoupper(mb_substr((string) $user->name, 0, 1)) }}</span>
                                <span class="ap-usercell-text">
                                    <strong>{{ $user->name }}</strong>
                                    <span class="ap-muted" dir="ltr">{{ $user->email ?? '—' }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="ap-muted ap-nowrap" dir="ltr">{{ $user->phone ?? '—' }}</td>
                        <td class="ap-nowrap">{{ $user->role->value === 'client' ? __('Client') : __('Professional') }}</td>
                        <td>
                            <span class="ap-pill {{ $user->status === UserStatus::Active ? 'ap-pill-ok' : 'ap-pill-bad' }}">
                                {{ $user->status === UserStatus::Active ? __('Active') : __('Suspended') }}
                            </span>
                        </td>
                        <td class="ap-muted ap-nowrap">{{ $user->created_at?->format('d/m/Y') }}</td>
                        <td class="ap-actions">
                            <div class="ap-icons">
                                <button type="button" wire:click="edit({{ $user->id }})" class="ap-ic" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>
                                <button type="button" wire:click="openPassword({{ $user->id }})" class="ap-ic" title="{{ __('Password') }}" aria-label="{{ __('Password') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.5 7.5 19 4m0 0 2 2m-2-2-3.5 3.5M9.5 11.5a4.5 4.5 0 1 1-6.4 6.4 4.5 4.5 0 0 1 6.4-6.4Zm0 0 6-6m0 0 2.5 2.5"/></svg></button>
                                @if ($user->status === UserStatus::Active)
                                    <button type="button" wire:click="suspend({{ $user->id }})" wire:confirm="{{ __('Suspend this user? They will not be able to sign in.') }}" class="ap-ic ap-ic-warn" title="{{ __('Suspend') }}" aria-label="{{ __('Suspend') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM5.6 5.6l12.8 12.8"/></svg></button>
                                @else
                                    <button type="button" wire:click="reinstate({{ $user->id }})" class="ap-ic ap-ic-ok" title="{{ __('Reinstate') }}" aria-label="{{ __('Reinstate') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm-3.5 9 2.5 2.5 4.5-5"/></svg></button>
                                @endif
                                <button type="button" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Delete this account? Personal data is removed for good; past bookings and payments are kept without the person’s details.') }}" class="ap-ic ap-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="ap-empty">{{ __('No users match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="ap-count-line">{{ __(':count users', ['count' => $users->total()]) }}</p>
    <div class="ap-pager">{{ $users->links() }}</div>

    {{-- Add / edit --}}
    @if ($showForm)
        <div class="ap-overlay" wire:key="user-form" wire:keydown.escape.window="closeForm">
            <form class="ap-modal" wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="user-form-title">
                <h3 id="user-form-title">{{ $editingId ? __('Edit user') : __('Add user') }}</h3>
                <div class="ap-form">
                    <div class="ap-field ap-wide">
                        <label for="u-name">{{ __('Full name') }}</label>
                        <input id="u-name" type="text" wire:model="name" class="ap-input" autocomplete="off">
                        @error('name')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="u-email">{{ __('E-mail') }}</label>
                        <input id="u-email" type="email" wire:model="email" class="ap-input" autocomplete="off" dir="ltr">
                        @error('email')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="u-phone">{{ __('Phone') }}</label>
                        <input id="u-phone" type="text" wire:model="phone" class="ap-input" autocomplete="off" dir="ltr" placeholder="+2126…">
                        @error('phone')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="u-city">{{ __('City') }}</label>
                        <input id="u-city" type="text" list="u-cities" wire:model="city" class="ap-input" autocomplete="off">
                        <datalist id="u-cities">
                            @foreach ($cities as $cityName)
                                <option value="{{ $cityName }}">{{ __($cityName) }}</option>
                            @endforeach
                        </datalist>
                        @error('city')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="u-address">{{ __('Address') }}</label>
                        <input id="u-address" type="text" wire:model="address" class="ap-input" autocomplete="off">
                        @error('address')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    @if (! $editingId)
                        <div class="ap-field">
                            <label for="u-role">{{ __('Role') }}</label>
                            <select id="u-role" wire:model.live="role" class="ap-select">
                                <option value="client">{{ __('Client') }}</option>
                                <option value="tradesperson">{{ __('Professional') }}</option>
                            </select>
                            @error('role')<span class="ap-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="ap-field">
                            <label for="u-password">{{ __('Password') }}</label>
                            <x-password-input id="u-password" wire:model="password" class="ap-input" autocomplete="new-password"/>
                            <span class="ap-hint">{{ __('At least 8 characters, with letters and numbers.') }}</span>
                            @error('password')<span class="ap-err">{{ $message }}</span>@enderror
                        </div>
                        @if ($role === 'tradesperson')
                            <div class="ap-field">
                                <label for="u-cat">{{ __('Main trade') }}</label>
                                <select id="u-cat" wire:model="category_id" class="ap-select">
                                    <option value="">{{ __('Choose…') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ __($category->name) }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')<span class="ap-err">{{ $message }}</span>@enderror
                            </div>
                            <div class="ap-field">
                                <label for="u-years">{{ __('Years of experience') }}</label>
                                <input id="u-years" type="number" min="0" max="80" wire:model="years_experience" class="ap-input">
                                @error('years_experience')<span class="ap-err">{{ $message }}</span>@enderror
                            </div>
                        @endif
                    @endif
                    @if ($role === 'tradesperson')
                        <div class="ap-field ap-wide">
                            <label for="u-bio">{{ __('Short presentation') }}</label>
                            <textarea id="u-bio" rows="3" wire:model="bio" class="ap-textarea"></textarea>
                            @error('bio')<span class="ap-err">{{ $message }}</span>@enderror
                        </div>
                    @endif
                    <div class="ap-field">
                        <label for="u-status">{{ __('Status') }}</label>
                        <select id="u-status" wire:model="status" class="ap-select">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="suspended">{{ __('Suspended') }}</option>
                        </select>
                    </div>
                </div>
                <div class="ap-modal-foot">
                    <button type="button" wire:click="closeForm" class="ap-btn ap-ghost">{{ __('Cancel') }}</button>
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="save">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Change password --}}
    @if ($passwordUserId)
        <div class="ap-overlay" wire:key="user-password" wire:keydown.escape.window="closePassword">
            <form class="ap-modal" wire:submit="savePassword" role="dialog" aria-modal="true" aria-labelledby="user-pass-title" style="max-width: 28rem">
                <h3 id="user-pass-title">{{ __('Change password') }}</h3>
                <p class="ap-hint" style="margin: -.4rem 0 1rem">{{ __('Set a new password for this user. They will be signed out everywhere.') }}</p>
                <div class="ap-form" style="grid-template-columns: minmax(0, 1fr)">
                    <div class="ap-field">
                        <label for="np">{{ __('New password') }}</label>
                        <x-password-input id="np" wire:model="newPassword" class="ap-input" autocomplete="new-password"/>
                        <span class="ap-hint">{{ __('At least 8 characters, with letters and numbers.') }}</span>
                        @error('newPassword')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="npc">{{ __('Confirm password') }}</label>
                        <x-password-input id="npc" wire:model="newPasswordConfirmation" class="ap-input" autocomplete="new-password"/>
                        @error('newPasswordConfirmation')<span class="ap-err">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ap-modal-foot">
                    <button type="button" wire:click="closePassword" class="ap-btn ap-ghost">{{ __('Cancel') }}</button>
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="savePassword">{{ __('Change password') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- CSV import --}}
    @if ($showImport)
        <div class="ap-overlay" wire:key="user-import" wire:keydown.escape.window="closeImport">
            <form class="ap-modal" wire:submit="import" role="dialog" aria-modal="true" aria-labelledby="user-import-title">
                <h3 id="user-import-title">{{ __('Import users from CSV') }}</h3>
                <p class="ap-hint" style="margin: -.4rem 0 1rem">{{ __('Columns: name, email, phone, role (client), password. Existing e-mails and phone numbers are skipped; nothing is overwritten.') }}</p>
                <button type="button" wire:click="templateCsv" class="ap-btn ap-ghost ap-sm" style="margin-bottom: 1rem">{{ __('Download the template') }}</button>
                <div class="ap-field">
                    <label for="imp">{{ __('CSV file') }}</label>
                    <input id="imp" type="file" wire:model="importFile" accept=".csv,text/csv,text/plain" class="ap-input">
                    @error('importFile')<span class="ap-err">{{ $message }}</span>@enderror
                </div>
                @if ($importReport)
                    <div class="ap-note {{ $importReport['errors'] ? 'ap-note-bad' : '' }}" style="margin-top: 1rem">
                        <strong>{{ __(':created created, :skipped skipped', ['created' => $importReport['created'], 'skipped' => $importReport['skipped']]) }}</strong>
                        @if ($importReport['errors'])
                            <ul>@foreach ($importReport['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                        @endif
                    </div>
                @endif
                <div class="ap-modal-foot">
                    <button type="button" wire:click="closeImport" class="ap-btn ap-ghost">{{ __('Close') }}</button>
                    <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="import,importFile">{{ __('Import') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
