<div class="ap">
    <div class="ap-head">
        <div>
            <h2 class="ap-h">{{ __('Announcements') }}</h2>
            <p class="ap-sub">{{ __('Send a notification to the account of your clients and professionals. It appears in their dashboard and in the mobile app.') }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="ap-note" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="send" class="ap-card" style="margin-bottom: 1rem">
        <div class="ap-form">
            <div class="ap-field">
                <label for="an-aud">{{ __('Audience') }}</label>
                <select id="an-aud" wire:model.live="audience" class="ap-select">
                    <option value="clients">{{ __('All clients') }}</option>
                    <option value="professionals">{{ __('All professionals') }}</option>
                    <option value="everyone">{{ __('Everyone') }}</option>
                    <option value="user">{{ __('One account (by email)') }}</option>
                </select>
                @error('audience')<span class="ap-err">{{ $message }}</span>@enderror
            </div>
            @if ($audience === 'user')
                <div class="ap-field">
                    <label for="an-email">{{ __('Email') }}</label>
                    <input id="an-email" type="email" wire:model="email" class="ap-input" dir="ltr" autocomplete="off">
                    @error('email')<span class="ap-err">{{ $message }}</span>@enderror
                </div>
            @endif
            <div class="ap-field ap-wide">
                <label for="an-title">{{ __('Title') }}</label>
                <input id="an-title" type="text" wire:model="title" class="ap-input" maxlength="120" autocomplete="off">
                @error('title')<span class="ap-err">{{ $message }}</span>@enderror
            </div>
            <div class="ap-field ap-wide">
                <label for="an-body">{{ __('Message') }}</label>
                <textarea id="an-body" wire:model="body" class="ap-textarea" rows="4" maxlength="500"></textarea>
                @error('body')<span class="ap-err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="ap-modal-foot">
            <button type="submit" class="ap-btn ap-primary" wire:loading.attr="disabled" wire:target="send">{{ __('Send the announcement') }}</button>
        </div>
    </form>

    <div class="ap-tablewrap">
        <table class="ap-table">
            <thead>
                <tr>
                    <th>{{ __('Announcement') }}</th>
                    <th>{{ __('Audience') }}</th>
                    <th>{{ __('Sent') }}</th>
                    <th>{{ __('Read') }}</th>
                    <th>{{ __('Date') }}</th>
                    <th class="ap-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history as $row)
                    <tr wire:key="an-{{ $row['batch'] }}">
                        <td><strong>{{ $row['title'] }}</strong><div class="ap-muted">{{ \Illuminate\Support\Str::limit($row['message'], 90) }}</div></td>
                        <td class="ap-muted">{{ match ($row['audience']) { 'clients' => __('All clients'), 'professionals' => __('All professionals'), 'user' => __('One account'), default => __('Everyone') } }}</td>
                        <td>{{ $row['sent'] }}</td>
                        <td>{{ $row['read'] }}</td>
                        <td class="ap-muted" dir="ltr">{{ $row['at']?->format('Y-m-d H:i') }}</td>
                        <td class="ap-actions">
                            <div class="ap-icons">
                                <button type="button" wire:click="retract('{{ $row['batch'] }}')" wire:confirm="{{ __('Withdraw this announcement from every account?') }}" class="ap-ic ap-ic-danger" title="{{ __('Withdraw') }}" aria-label="{{ __('Withdraw') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="ap-empty">{{ __('No announcement sent yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
