<div>
    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Email') }}</label>
            <input wire:model="email" id="email" type="email" autocomplete="email"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-imperial-blue focus:ring-imperial-blue">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Password') }}</label>
            <x-password-input wire:model="password" id="password" autocomplete="current-password"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-imperial-blue focus:ring-imperial-blue"/>
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white hover:bg-imperial-blue/90">
            {{ __('Sign in') }}
        </button>
    </form>
</div>
