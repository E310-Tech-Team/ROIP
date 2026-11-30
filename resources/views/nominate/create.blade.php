<x-public-layout seo-title="Reach4Christ Regional Team Nomination">
    @php($title = 'Reach4Christ Regional Team Nomination')

    <h1 class="text-2xl sm:text-3xl font-extrabold text-white text-center tracking-tight">{{ $title }}</h1>
    <p class="mt-2 mb-6 text-center text-brand-secondary text-sm sm:text-base">
        Each RCCG region nominates a team of 7 for Reach4Christ outreach. One submission per region, so agree the names first.
    </p>

    @if ($errors->any())
        <div role="alert" class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 text-sm">
            <p class="font-semibold">Please fix the following and submit again:</p>
            <ul class="mt-2 list-disc pl-5 space-y-1">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="nomination-form" method="POST" action="{{ route('nominate.store') }}" class="space-y-4" novalidate>
        @csrf

        <section class="bg-white rounded-2xl shadow-xl p-4 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900">Step 1. Choose your region</h2>
            <x-input-label for="region_id" value="RCCG region" class="mt-3" />
            <select id="region_id" name="region_id" required
                    class="block mt-1 w-full min-h-[44px] border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm text-base">
                <option value="">Select your region</option>
                @foreach ($regions as $region)
                    <option value="{{ $region->id }}" {{ (string) old('region_id', $selectedRegionId) === (string) $region->id ? 'selected' : '' }} {{ $region->has_nomination ? 'disabled' : '' }}>
                        {{ $region->name }}@if ($region->has_nomination) - Nomination received @endif
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('region_id')" class="mt-1" />
        </section>

        <h2 class="text-lg font-bold text-white pt-2">Step 2. The 7 nominees</h2>

        @foreach ($positions as $key => $label)
            <section class="bg-white rounded-2xl shadow-xl p-4 sm:p-6">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center rounded-full bg-brand-primary/10 text-brand-primary text-xs font-bold uppercase tracking-wide px-3 py-1">
                        {{ $label }}@if ($key === 'chairman') &middot; {{ $chairmanNote }}@endif
                    </span>
                </div>
                @if ($key === 'chairman')
                    <p class="text-sm text-gray-600 mb-3">
                        The Chairman is the Regional Coordinator and also acts as the R4C Rep for the region.
                    </p>
                @endif
                <x-nomination.person-fields :base="'nominees['.$key.']'" :dot="'nominees.'.$key"
                                            :default-country-code="$defaultCountryCode" />
            </section>
        @endforeach

        <section class="bg-white rounded-2xl shadow-xl p-4 sm:p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-3">Step 3. Who is submitting?</h2>
            <x-nomination.person-fields base="submitter" dot="submitter" :show-role="true" :autofill="true"
                                        :default-country-code="$defaultCountryCode" />
            <p class="mt-3 text-xs text-gray-500">If you give an email we will send a receipt with your reference code.</p>
        </section>

        {{-- Honeypot: hidden from people, bots tend to fill it. --}}
        <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
            <label for="website">Leave this field empty</label>
            <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <section class="bg-white rounded-2xl shadow-xl p-4 sm:p-6">
            <label class="flex items-start gap-3">
                <input type="checkbox" name="confirm_agreed" value="1" @checked(old('confirm_agreed')) required
                       class="mt-1 h-5 w-5 rounded border-gray-300 text-brand-primary focus:ring-brand-primary">
                <span class="text-sm text-gray-800">I confirm these nominations are agreed by the region.</span>
            </label>
            <x-input-error :messages="$errors->get('confirm_agreed')" class="mt-1" />

            <button type="submit" id="nomination-submit"
                    class="mt-4 w-full min-h-[48px] inline-flex items-center justify-center px-6 py-3 bg-brand-accent text-brand-dark-text font-bold rounded-lg shadow-lg hover:bg-gold-400 border-b-4 border-gold-700 active:border-b-0 active:translate-y-0.5 transition-all focus:outline-none focus:ring-2 focus:ring-brand-primary focus:ring-offset-2 disabled:opacity-60 disabled:cursor-wait">
                Submit nominations
            </button>
        </section>
    </form>

    <script>
        // A double tap on a slow connection would send a second POST that loses the
        // race and shows "already submitted" instead of the reference code.
        (function () {
            var form = document.getElementById('nomination-form');
            var button = document.getElementById('nomination-submit');
            var label = button.textContent;
            form.addEventListener('submit', function () {
                button.disabled = true;
                button.textContent = 'Submitting...';
            });
            window.addEventListener('pageshow', function () {
                button.disabled = false;
                button.textContent = label;
            });
        })();
    </script>
</x-public-layout>
