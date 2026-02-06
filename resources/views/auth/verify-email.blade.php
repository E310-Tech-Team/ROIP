<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Thanks for signing up! Before getting started, please verify your email address by entering the 6-digit code we just emailed to you. If you didn\'t receive the code, we can send another.') }}
    </div>

    @if (session('status') == 'verification-code-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification code has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.verify') }}" class="mt-6 space-y-2">
        @csrf

        <x-input-label for="code" :value="__('Verification Code')" />
        <x-text-input
            id="code"
            name="code"
            class="block w-full"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            placeholder="123456"
            :value="old('code')"
            required
        />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />

        <div class="flex items-center gap-3 pt-2">
            <x-primary-button>
                {{ __('Verify Email') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-secondary-button type="submit">
                {{ __('Resend Verification Code') }}
            </x-secondary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-accent">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
