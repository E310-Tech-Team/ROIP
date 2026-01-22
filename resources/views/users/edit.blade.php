<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit User') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="{{ route('users.update', $user) }}" method="POST" x-data="{ 
                        roleId: '{{ old('role_id', $user->role_id) }}',
                        roles: {{ $roles->mapWithKeys(fn($r) => [$r->id => $r->name])->toJson() }}
                    }">
                        @csrf
                        @method('PUT')
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Name -->
                            <div>
                                <x-input-label for="name" :value="__('Name')" />
                                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $user->name)" required autofocus />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            <!-- Email -->
                            <div>
                                <x-input-label for="email" :value="__('Email')" />
                                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $user->email)" required />
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>

                            <!-- Role -->
                            <div>
                                <x-input-label for="role_id" :value="__('Role')" />
                                <select id="role_id" name="role_id" x-model="roleId" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500" required>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}" {{ $user->role_id == $role->id ? 'selected' : '' }}>
                                            {{ $role->label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
                            </div>

                            <!-- State Selection -->
                            <div x-show="roles[roleId] === 'state_coordinator' || roles[roleId] === 'light_bearer' || roles[roleId] === 'super_admin'">
                                <x-input-label for="state_id" :value="__('State')" />
                                <select id="state_id" name="state_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">-- Select State --</option>
                                    @foreach($states as $state)
                                        <option value="{{ $state->id }}" {{ old('state_id', $user->state_id) == $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('state_id')" class="mt-2" />
                            </div>

                            <!-- Partner Selection (Visible for NGO Admin) -->
                            <div x-show="roles[roleId] === 'ngo_admin'">
                                <x-input-label for="partner_id" :value="__('Partner Organization')" />
                                <select id="partner_id" name="partner_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                    <option value="">-- Select Partner --</option>
                                    @foreach($partners as $partner)
                                        <option value="{{ $partner->id }}" {{ old('partner_id', $user->partner_id) == $partner->id ? 'selected' : '' }}>{{ $partner->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('partner_id')" class="mt-2" />
                            </div>

                            <!-- Initiative Selection (Visible for Initiative Admin) -->
                            <div class="md:col-span-2" x-show="roles[roleId] === 'initiative_admin'">
                                <x-input-label :value="__('Assign Initiatives')" />
                                <div class="mt-2 grid grid-cols-2 md:grid-cols-4 gap-4">
                                    @php $userInitiatives = $user->accessibleInitiatives->pluck('id')->toArray(); @endphp
                                    @foreach($initiatives as $initiative)
                                        <label class="inline-flex items-center">
                                            <input type="checkbox" name="initiative_ids[]" value="{{ $initiative->id }}" 
                                                class="rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-500"
                                                {{ in_array($initiative->id, old('initiative_ids', $userInitiatives)) ? 'checked' : '' }}>
                                            <span class="ml-2 text-sm text-gray-600">{{ $initiative->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <x-input-error :messages="$errors->get('initiative_ids')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-6 gap-4">
                            <a href="{{ route('users.index') }}" class="text-sm text-gray-600 underline">Cancel</a>
                            <x-primary-button class="bg-primary-600 hover:bg-primary-700">
                                {{ __('Update User') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
