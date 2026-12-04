{{-- Password field with a show/hide eye. Pass the usual input attributes (id, wire:model, class, autocomplete…). --}}
<div class="pw-wrap" x-data="{ show: false }">
    <input {{ $attributes }} type="password" :type="show ? 'text' : 'password'">
    <button type="button" class="pw-eye" @click="show = ! show" :aria-pressed="show ? 'true' : 'false'" :aria-label="show ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'" :title="show ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'">
        <svg x-show="! show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg x-show="show" x-cloak style="display: none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.5C3.7 8.2 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg>
    </button>
</div>
