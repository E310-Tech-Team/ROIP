<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('A social account is trying to link to an existing email address. Please confirm your password to authorise this.') }}
    </div>

    @if (session('info'))
        <div class="mb-4 text-sm text-blue-600">{{ session('info') }}</div>
    @endif

    <form method="POST" action="{{ route('social.confirm-link.submit') }}">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full"
                type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button>{{ __('Confirm & Link Account') }}</x-primary-button>
        </div>
    </form>
</x-guest-layout>
