{{-- base: input name prefix (nominees[chairman]); dot: same path in dot notation (nominees.chairman);
     autofill: let the browser fill the submitter's own details, never a nominee's --}}
@props([
    'base',
    'dot',
    'defaultCountryCode' => '+234',
    'showRole' => false,
    'emailHint' => 'Optional',
    'autofill' => false,
])
@php
    $inputClass = 'block mt-1 w-full min-h-[44px] border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm text-base';
    $id = str_replace(['[', ']'], ['_', ''], $base);
    $oldValue = fn (string $field, $default = '') => old("$dot.$field", $default);
    $autocomplete = fn (string $token) => $autofill ? $token : 'off';
@endphp

<div class="space-y-4">
    <div>
        <x-input-label for="{{ $id }}_name" value="Full name" />
        <input id="{{ $id }}_name" type="text" name="{{ $base }}[name]" value="{{ $oldValue('name') }}"
               maxlength="120" autocomplete="{{ $autocomplete('name') }}" required class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get($dot.'.name')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="{{ $id }}_phone_national" value="Phone / WhatsApp" />
        <div class="mt-1 flex gap-2">
            <input id="{{ $id }}_phone_country_code" type="text" name="{{ $base }}[phone_country_code]"
                   value="{{ $oldValue('phone_country_code', $defaultCountryCode) }}" inputmode="tel" maxlength="6"
                   autocomplete="{{ $autocomplete('tel-country-code') }}" aria-label="Country code" required
                   class="w-24 shrink-0 min-h-[44px] border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm text-base">
            <input id="{{ $id }}_phone_national" type="tel" name="{{ $base }}[phone_national]"
                   value="{{ $oldValue('phone_national') }}" inputmode="tel" maxlength="25" placeholder="8012345678"
                   autocomplete="{{ $autocomplete('tel-national') }}" required
                   class="flex-1 min-w-0 min-h-[44px] border-gray-300 focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm text-base">
        </div>
        <x-input-error :messages="$errors->get($dot.'.phone')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="{{ $id }}_email" value="Email ({{ strtolower($emailHint) }})" />
        <input id="{{ $id }}_email" type="email" name="{{ $base }}[email]" value="{{ $oldValue('email') }}"
               maxlength="190" autocomplete="{{ $autocomplete('email') }}" inputmode="email" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get($dot.'.email')" class="mt-1" />
    </div>

    @if ($showRole)
        <div>
            <x-input-label for="{{ $id }}_role" value="Your role in the region (optional)" />
            <input id="{{ $id }}_role" type="text" name="{{ $base }}[role]" value="{{ $oldValue('role') }}"
                   maxlength="120" autocomplete="off" placeholder="e.g. Regional Secretary" class="{{ $inputClass }}">
            <x-input-error :messages="$errors->get($dot.'.role')" class="mt-1" />
        </div>
    @endif
</div>
