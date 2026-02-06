<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Section: Profile Photo -->
        <div>
            <x-input-label for="profile_photo" :value="__('Profile Photo')" />
            <div class="mt-2 flex items-center gap-4">
                @if($user->profile_photo_path)
                    <img src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="{{ $user->name }}" class="w-20 h-20 rounded-full object-cover border border-gray-200 shadow-sm">
                @else
                    <div class="w-20 h-20 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 font-bold text-xl border border-gray-200">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <input type="file" id="profile_photo" name="profile_photo" class="block w-full text-sm text-gray-500
                    file:mr-4 file:py-2 file:px-4
                    file:rounded-full file:border-0
                    file:text-sm file:font-semibold
                    file:bg-brand-primary file:text-white
                    hover:file:bg-brand-dark-green" accept="image/*" />
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('profile_photo')" />
        </div>

        <!-- Phone Number -->
        <div>
            <x-input-label for="phone" :value="__('Phone Number')" />
            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $user->phone)" required />
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('profileForm', () => ({
                    isRccgMember: @js(old("is_rccg_member", (string) (($user->is_rccg_member ?? 0) ? 1 : 0))),
                    accountType: @js(old("account_type", $user->account_type ?? "")),
                    rccgRegionId: @js(old("rccg_region_id", $user->rccg_region_id ?? "")),
                    rccgProvinceId: @js(old("rccg_province_id", $user->rccg_province_id ?? "")),
                    rccgProvinces: @js($rccgProvinces ?? []),
                    get filteredRccgProvinces() {
                        const rid = String(this.rccgRegionId || "");
                        return this.rccgProvinces.filter(p => String(p.rccg_region_id) === rid);
                    }
                }));
            });
        </script>
        <div x-data="profileForm">
            <!-- RCCG Member Status -->
            <div>
                <span class="block font-medium text-sm text-gray-700">Are you an RCCG Member?</span>
                <div class="mt-2 space-x-4">
                    <label class="inline-flex items-center">
                        <input type="radio" name="is_rccg_member" value="1" x-model="isRccgMember" class="text-brand-primary focus:ring-brand-primary" required>
                        <span class="ml-2">Yes</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="radio" name="is_rccg_member" value="0" x-model="isRccgMember" @change="rccgRegionId=''; rccgProvinceId='';" class="text-brand-primary focus:ring-brand-primary">
                        <span class="ml-2">No</span>
                    </label>
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('is_rccg_member')" />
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
                <x-input-error class="mt-2" :messages="$errors->get('rccg_region_id')" />
            </div>

            <div class="mt-4" x-show="isRccgMember === '1'">
                <x-input-label for="rccg_province_id" :value="__('RCCG Province')" />
                <select id="rccg_province_id" name="rccg_province_id" x-model="rccgProvinceId" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm">
                    <option value="">Select Province</option>
                    <template x-for="p in filteredRccgProvinces" :key="p.id">
                        <option :value="p.id" x-text="p.name"></option>
                    </template>
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('rccg_province_id')" />
            </div>

            <!-- Account Type + Conditional Fields -->
            <div class="mt-4">
                <x-input-label for="account_type" :value="__('You Are Registered As')" />
                <select id="account_type" name="account_type" x-model="accountType" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" required>
                    <option value="">Select One</option>
                    <option value="individual">Individual</option>
                    <option value="group">Group</option>
                    <option value="church">Church</option>
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('account_type')" />
            </div>

            <div x-show="accountType === 'individual'" class="mt-4">
                <x-input-label for="denomination" :value="__('Denomination')" />
                <x-text-input id="denomination" name="denomination" type="text" class="mt-1 block w-full" :value="old('denomination', $user->denomination)" />
                <x-input-error class="mt-2" :messages="$errors->get('denomination')" />
            </div>

            <div x-show="accountType === 'group' || accountType === 'church'" class="mt-4 space-y-4">
                <div>
                    <label for="organization_name" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Name' : 'Group Name'"></label>
                    <x-text-input id="organization_name" name="organization_name" type="text" class="mt-1 block w-full" :value="old('organization_name', $user->organization_name)" />
                    <x-input-error class="mt-2" :messages="$errors->get('organization_name')" />
                </div>

                <div>
                    <label for="organization_website" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Website (optional)' : 'Group Website (optional)'"></label>
                    <x-text-input id="organization_website" name="organization_website" type="url" class="mt-1 block w-full" :value="old('organization_website', $user->organization_website)" placeholder="https://example.com" />
                    <x-input-error class="mt-2" :messages="$errors->get('organization_website')" />
                </div>

                <div>
                    <label for="organization_social" class="block font-medium text-sm text-gray-700" x-text="accountType === 'church' ? 'Church Social Media (optional)' : 'Group Social Media (optional)'"></label>
                    <x-text-input id="organization_social" name="organization_social" type="text" class="mt-1 block w-full" :value="old('organization_social', $user->organization_social)" placeholder="@handle or URL" />
                    <x-input-error class="mt-2" :messages="$errors->get('organization_social')" />
                </div>
            </div>
        </div>

        <!-- State of Residence -->
        <div>
            <x-input-label for="state_of_residence" :value="__('State of Residence')" />
            <select id="state_of_residence" name="state_of_residence" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" required>
                <option value="">Select State</option>
                @foreach([
                    'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT - Abuja', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Others'
                ] as $state)
                    <option value="{{ $state }}" {{ old('state_of_residence', $user->state_of_residence) == $state ? 'selected' : '' }}>{{ $state }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('state_of_residence')" />
        </div>

        <!-- Address -->
        <div>
            <x-input-label for="address" :value="__('Address')" />
            <textarea id="address" name="address" class="block mt-1 w-full border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm" rows="2" required>{{ old('address', $user->address) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('address')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
