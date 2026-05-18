<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Report Outreach: {{ $initiative->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form
                        action="{{ route('outreach.store', $initiative) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-offline-outreach="true"
                        data-offline-sync-url="{{ route('outreach.sync-offline') }}"
                        data-initiative-id="{{ $initiative->id }}"
                        x-data="{
                        selectedLocation: '{{ old('location_id') }}',
                        isNewLocation: {{ old('new_location_name') ? 'true' : 'false' }},
                    }">
                        @csrf

                        {{-- Per-submission idempotency key — guards against
                             double-clicks and accidental retries. --}}
                        <input
                            type="hidden"
                            name="idempotency_key"
                            value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}"
                        >

                        {{-- Validation Errors --}}
                        @if ($errors->any())
                            <div class="mb-4 p-4 text-red-700 bg-red-100 rounded-lg">
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Location Selection -->
                        <div class="mb-6 border-b pb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Location Details</h3>

                            <div class="mb-4">
                                <x-input-label for="location_id" :value="__('Select Location')" />
                                <select
                                    name="location_id"
                                    id="location_id"
                                    x-model="selectedLocation"
                                    @change="isNewLocation = selectedLocation === '__new__'"
                                    class="block mt-1 w-full border-gray-300 rounded-md shadow-sm"
                                >
                                    <option value="">-- Choose Location --</option>
                                    <option value="__new__">-- Add New Location --</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}">{{ $location->name }} ({{ $location->type }}, {{ $location->state->name ?? 'Unknown State' }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="isNewLocation" style="display: none;">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <x-input-label for="new_location_name" :value="__('Location Name')" />
                                        <x-text-input id="new_location_name" class="block mt-1 w-full" type="text" name="new_location_name" :value="old('new_location_name')" placeholder="e.g. UNILAG Main Auditorium" />
                                    </div>
                                    <div>
                                        <x-input-label for="new_location_type" :value="__('Location Type')" />
                                        <select name="new_location_type" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
                                            <option value="School" {{ old('new_location_type') === 'School' ? 'selected' : '' }}>School</option>
                                            <option value="Campus" {{ old('new_location_type') === 'Campus' ? 'selected' : '' }}>Campus</option>
                                            <option value="Crusade Ground" {{ old('new_location_type') === 'Crusade Ground' ? 'selected' : '' }}>Crusade Ground</option>
                                            <option value="Street/Community" {{ old('new_location_type') === 'Street/Community' ? 'selected' : '' }}>Street & Community</option>
                                            <option value="Event Venue" {{ old('new_location_type') === 'Event Venue' ? 'selected' : '' }}>Event Venue</option>
                                            <option value="Other" {{ old('new_location_type') === 'Other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                    <div>
                                        <x-input-label for="new_location_state_id" :value="__('State')" />
                                        <select id="new_location_state_id" name="new_location_state_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
                                            <option value="">-- Select State --</option>
                                            @foreach($states as $state)
                                                <option value="{{ $state->id }}" {{ (string) old('new_location_state_id') === (string) $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-span-1 md:col-span-2">
                                        <x-input-label for="new_location_address" :value="__('Address')" />
                                        <x-text-input id="new_location_address" class="block mt-1 w-full" type="text" name="new_location_address" :value="old('new_location_address')" />
                                    </div>
                                </div>
                                <button type="button" @click="isNewLocation = false; selectedLocation = ''" class="text-sm text-gray-600 mt-2 hover:underline">Cancel and select existing</button>
                            </div>
                        </div>

                        <!-- Core Stats -->
                        <div class="mb-6 border-b pb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Impact Details</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="attendance" :value="__('Total Attendance')" />
                                    <x-text-input id="attendance" class="block mt-1 w-full" type="number" name="attendance" :value="old('attendance')" required min="0" />
                                </div>
                                <div>
                                    <x-input-label for="souls_saved" :value="__('Souls Saved')" />
                                    <x-text-input id="souls_saved" class="block mt-1 w-full" type="number" name="souls_saved" :value="old('souls_saved')" required min="0" />
                                </div>
                                <div>
                                    <x-input-label for="rededications" :value="__('Rededications')" />
                                    <x-text-input id="rededications" class="block mt-1 w-full" type="number" name="rededications" :value="old('rededications')" min="0" />
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic Fields -->
                        @if($initiative->custom_fields && count($initiative->custom_fields) > 0)
                            <div class="mb-6 border-b pb-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Initiative Details</h3>
                                <div class="space-y-4">
                                    @foreach($initiative->custom_fields as $index => $field)
                                        <div>
                                            <label class="block font-medium text-sm text-gray-700">
                                                {{ $field['label'] }}
                                                @if(isset($field['required']) && $field['required']) <span class="text-red-500">*</span> @endif
                                            </label>

                                            @if(!empty($field['description']))
                                                <p class="text-xs text-gray-500 mb-1">{{ $field['description'] }}</p>
                                            @endif

                                            @if($field['type'] === 'text')
                                                <input type="text" name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                            @elseif($field['type'] === 'number')
                                                <input type="number" name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                            @elseif($field['type'] === 'textarea')
                                                <textarea name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}></textarea>
                                            @elseif($field['type'] === 'select')
                                                <select name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                                    <option value="">-- Select --</option>
                                                    @foreach(explode(',', $field['options'] ?? '') as $option)
                                                        <option value="{{ trim($option) }}">{{ trim($option) }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif($field['type'] === 'boolean')
                                                <select name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                                    <option value="Yes">Yes</option>
                                                    <option value="No">No</option>
                                                </select>
                                            @elseif($field['type'] === 'date')
                                                <input type="date" name="answers[{{ $field['label'] }}]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                            @elseif($field['type'] === 'date_range')
                                                <div class="grid grid-cols-2 gap-4">
                                                    <div>
                                                        <label class="text-xs text-gray-500">Start Date</label>
                                                        <input type="date" name="answers[{{ $field['label'] }}][start]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                                    </div>
                                                    <div>
                                                        <label class="text-xs text-gray-500">End Date</label>
                                                        <input type="date" name="answers[{{ $field['label'] }}][end]" class="border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm block mt-1 w-full" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                                    </div>
                                                </div>
                                            @elseif($field['type'] === 'file')
                                                <input type="file" name="answers[{{ $field['label'] }}]" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-brand-primary file:text-white hover:file:bg-brand-dark-green mt-1" {{ isset($field['required']) && $field['required'] ? 'required' : '' }}>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Notes -->
                        <div class="mb-6">
                            <x-input-label for="notes" :value="__('Additional Notes / Testimony')" />
                            <textarea id="notes" name="notes" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm h-24">{{ old('notes') }}</textarea>
                        </div>

                        <div id="offline-sync-status" class="mb-4 hidden rounded-md border px-4 py-3 text-sm"></div>

                        <div class="flex items-center justify-end mt-4">
                            <x-primary-button class="ml-4 bg-primary-500 hover:bg-primary-600 w-full md:w-auto justify-center">
                                {{ __('Submit Report') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
