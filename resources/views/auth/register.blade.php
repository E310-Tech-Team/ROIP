<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Phone Number -->
        <div class="mt-4">
            <x-input-label for="phone" :value="__('Phone Number')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- State of Residence -->
        <div class="mt-4">
            <x-input-label for="state_of_residence" :value="__('State of Residence')" />
            <select id="state_of_residence" name="state_of_residence" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" required>
                <option value="">Select State</option>
                @foreach([
                    'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT - Abuja', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Others'
                ] as $state)
                    <option value="{{ $state }}" {{ old('state_of_residence') == $state ? 'selected' : '' }}>{{ $state }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('state_of_residence')" class="mt-2" />
        </div>

        <!-- Address -->
        <div class="mt-4">
            <x-input-label for="address" :value="__('Address')" />
            <textarea id="address" name="address" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" rows="2">{{ old('address') }}</textarea>
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <!-- RCCG Member Status & Region/Parish -->
        <div class="mt-4" x-data="{ isRccg: {{ old('is_rccg_member', 1) ? 'true' : 'false' }} }">
            <span class="block font-medium text-sm text-gray-700">Are you an RCCG Member?</span>
            <div class="mt-2 space-x-4">
                <label class="inline-flex items-center">
                    <input type="radio" name="is_rccg_member" value="1" x-model="isRccg" :checked="isRccg" class="text-brand-primary focus:ring-brand-primary">
                    <span class="ml-2">Yes</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" name="is_rccg_member" value="0" x-model="isRccg" @click="isRccg = false" class="text-brand-primary focus:ring-brand-primary">
                    <span class="ml-2">No</span>
                </label>
            </div>

            <!-- Region (Conditional) -->
            <div x-show="isRccg" class="mt-4">
                <x-input-label for="region" :value="__('Region')" />
                <select id="region" name="region" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm">
                    <option value="">Select Region</option>
                    @for($i = 1; $i <= 120; $i++)
                        <option value="Region {{ $i }}" {{ old('region') == "Region $i" ? 'selected' : '' }}>Region {{ $i }}</option>
                    @endfor
                </select>
                <x-input-error :messages="$errors->get('region')" class="mt-2" />
            </div>

            <!-- Parish Name (Conditional) -->
            <div x-show="isRccg" class="mt-4">
                <x-input-label for="parish_name" :value="__('Parish Name')" />
                <x-text-input id="parish_name" class="block mt-1 w-full" type="text" name="parish_name" :value="old('parish_name')" />
                <x-input-error :messages="$errors->get('parish_name')" class="mt-2" />
            </div>
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-accent" href="{{ route('login') }}">
                {{ __('Already have an account? Login') }}
            </a>

            <x-primary-button class="ms-4 bg-brand-accent text-brand-dark-text hover:bg-gold-400 border-b-4 border-gold-700 active:border-b-0 active:translate-y-0.5 transition-all shadow-lg">
                {{ __('Register') }}
            </x-primary-button>
        </div>

        <div class="mt-6">
            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-300"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2 bg-white text-gray-500">Or sign up with</span>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <a href="{{ route('social.redirect', 'google') }}" class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                    <span class="sr-only">Sign up with Google</span>
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .533 5.333.533 12S5.867 24 12.48 24c3.44 0 6.147-1.133 8.213-3.293 2.093-2.16 2.76-5.467 2.76-8.253 0-.76-.067-1.427-.2-1.933H12.48z"/>
                    </svg>
                    Google
                </a>

                <a href="{{ route('social.redirect', 'facebook') }}" class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                    <span class="sr-only">Sign up with Facebook</span>
                   <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" />
                    </svg>
                    Facebook
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>
