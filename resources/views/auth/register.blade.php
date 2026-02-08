<x-guest-layout>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('registrationForm', () => ({
                isRccgMember: @js(old("is_rccg_member", "")),
                accountType: @js(old("account_type", "")),
                rccgRegionId: @js(old("rccg_region_id", "")),
                rccgProvinceId: @js(old("rccg_province_id", "")),
                phoneCountryCode: @js(old("phone_country_code", "+234")),
                phoneNational: @js(old("phone_national", "")),
                rccgProvinces: @js($rccgProvinces ?? []),
                get filteredRccgProvinces() {
                    const rid = String(this.rccgRegionId || "");
                    return this.rccgProvinces.filter(p => String(p.rccg_region_id) === rid);
                },
                get fullPhone() {
                    const countryDigits = String(this.phoneCountryCode || "").replace(/[^\d]/g, "");
                    const nationalDigits = String(this.phoneNational || "").replace(/[^\d]/g, "");
                    if (!countryDigits || !nationalDigits) return "";
                    return `+${countryDigits}${nationalDigits}`;
                }
            }));
        });
    </script>
    <form method="POST" action="{{ route('register') }}" x-data="registrationForm">
        @csrf
        <input type="hidden" name="phone" :value="fullPhone" />

        <!-- Account Name (individual) / Contact Person Name (group/church) -->
        <div>
            <label for="name" class="block font-medium text-sm text-gray-700" x-text="(accountType === 'group' || accountType === 'church') ? 'Contact Person Name' : 'Full Name'"></label>
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- RCCG Member Status -->
        <div class="mt-4">
            <span class="block font-medium text-sm text-gray-700">Are you an RCCG Member?</span>
            <div class="mt-2 space-x-4">
                <label class="inline-flex items-center">
                    <input type="radio" name="is_rccg_member" value="1" x-model="isRccgMember" class="text-brand-primary focus:ring-brand-primary" required>
                    <span class="ml-2">Yes</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" name="is_rccg_member" value="0" x-model="isRccgMember" class="text-brand-primary focus:ring-brand-primary">
                    <span class="ml-2">No</span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('is_rccg_member')" class="mt-2" />
        </div>

        <!-- Account Type -->
        <div class="mt-4">
            <x-input-label for="account_type" :value="__('You Are Registering As')" />
            <select id="account_type" name="account_type" x-model="accountType" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" required>
                <option value="">Select One</option>
                <option value="individual" {{ old('account_type') === 'individual' ? 'selected' : '' }}>Individual</option>
                <option value="group" {{ old('account_type') === 'group' ? 'selected' : '' }}>Group</option>
                <option value="church" {{ old('account_type') === 'church' ? 'selected' : '' }}>Church</option>
            </select>
            <x-input-error :messages="$errors->get('account_type')" class="mt-2" />
        </div>

        <!-- RCCG Directory (only if RCCG Member) -->
        <div class="mt-4" x-show="isRccgMember === '1'">
            <x-input-label for="rccg_region_id" :value="__('RCCG Region')" />
            <select id="rccg_region_id" name="rccg_region_id" x-model="rccgRegionId" @change="rccgProvinceId=''" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm">
                <option value="">Select Region</option>
                @isset($rccgRegions)
                    @foreach($rccgRegions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                    @endforeach
                @endisset
            </select>
            <x-input-error :messages="$errors->get('rccg_region_id')" class="mt-2" />
        </div>

        <div class="mt-4" x-show="isRccgMember === '1'">
            <x-input-label for="rccg_province_id" :value="__('RCCG Province')" />
            <select id="rccg_province_id" name="rccg_province_id" x-model="rccgProvinceId" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm">
                <option value="">Select Province</option>
                <template x-for="p in filteredRccgProvinces" :key="p.id">
                    <option :value="p.id" x-text="p.name"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('rccg_province_id')" class="mt-2" />
        </div>

        <!-- Individual Fields -->
        <template x-if="accountType === 'individual'">
            <div class="mt-4 space-y-4">
                <div>
                    <div x-show="isRccgMember !== '1'">
                        <x-input-label for="denomination" :value="__('Denomination')" />
                        <x-text-input id="denomination" class="block mt-1 w-full" type="text" name="denomination" :value="old('denomination')" x-bind:required="isRccgMember !== '1'" />
                        <x-input-error :messages="$errors->get('denomination')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="phone_national" :value="__('Phone Number')" />
                    <div class="mt-1 flex gap-2">
                        <div class="w-28">
                            <x-text-input
                                id="phone_country_code"
                                class="block w-full"
                                type="text"
                                name="phone_country_code"
                                x-model="phoneCountryCode"
                                placeholder="+234"
                                inputmode="tel"
                                autocomplete="tel-country-code"
                                required
                            />
                        </div>
                        <div class="flex-1">
                            <x-text-input
                                id="phone_national"
                                class="block w-full"
                                type="tel"
                                name="phone_national"
                                x-model="phoneNational"
                                placeholder="8012345678"
                                inputmode="tel"
                                autocomplete="tel-national"
                                required
                            />
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('phone_country_code')" class="mt-2" />
                    <x-input-error :messages="$errors->get('phone_national')" class="mt-2" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="address" :value="__('Address')" />
                    <textarea id="address" name="address" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" rows="2" required>{{ old('address') }}</textarea>
                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="state_of_residence" :value="__('State')" />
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
            </div>
        </template>

        <!-- Group / Church Fields -->
        <template x-if="accountType === 'group' || accountType === 'church'">
            <div class="mt-4 space-y-4">
                <div>
                    <label for="organization_name" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Name' : 'Group Name'"></label>
                    <x-text-input id="organization_name" class="block mt-1 w-full" type="text" name="organization_name" :value="old('organization_name')" required />
                    <x-input-error :messages="$errors->get('organization_name')" class="mt-2" />
                </div>

                <div>
                    <label for="address" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Address' : 'Official Group Address'"></label>
                    <textarea id="address" name="address" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" rows="2" required>{{ old('address') }}</textarea>
                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="state_of_residence" :value="__('State')" />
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

                <div>
                    <label for="phone" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Contact Phone' : 'Group Contact Phone'"></label>
                    <div class="mt-1 flex gap-2">
                        <div class="w-28">
                            <x-text-input
                                id="phone_country_code"
                                class="block w-full"
                                type="text"
                                name="phone_country_code"
                                x-model="phoneCountryCode"
                                placeholder="+234"
                                inputmode="tel"
                                autocomplete="tel-country-code"
                                required
                            />
                        </div>
                        <div class="flex-1">
                            <x-text-input
                                id="phone_national"
                                class="block w-full"
                                type="tel"
                                name="phone_national"
                                x-model="phoneNational"
                                placeholder="8012345678"
                                inputmode="tel"
                                autocomplete="tel-national"
                                required
                            />
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('phone_country_code')" class="mt-2" />
                    <x-input-error :messages="$errors->get('phone_national')" class="mt-2" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <label for="organization_website" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Website (optional)' : 'Group Website (optional)'"></label>
                    <x-text-input id="organization_website" class="block mt-1 w-full" type="url" name="organization_website" :value="old('organization_website')" placeholder="https://example.com" />
                    <x-input-error :messages="$errors->get('organization_website')" class="mt-2" />
                </div>

                <div>
                    <label for="organization_social" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Social Media (optional)' : 'Group Social Media (optional)'"></label>
                    <x-text-input id="organization_social" class="block mt-1 w-full" type="text" name="organization_social" :value="old('organization_social')" placeholder="@handle or URL" />
                    <x-input-error :messages="$errors->get('organization_social')" class="mt-2" />
                </div>

                <div>
                    <label for="email" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Contact Email' : 'Group Contact Email'"></label>
                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
            </div>
        </template>

        <!-- Password -->
        <div class="mt-6">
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
