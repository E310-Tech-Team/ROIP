<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Initiative') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="{{ route('initiatives.update', $initiative) }}" method="POST" x-data="{ 
                        fields: {{ json_encode($initiative->custom_fields ?? []) }},
                        addField() {
                            this.fields.push({
                                label: '',
                                description: '',
                                type: 'text',
                                required: false,
                                options: ''
                            });
                        },
                        removeField(index) {
                            this.fields.splice(index, 1);
                        },
                        moveUp(index) {
                            if (index > 0) {
                                let item = this.fields[index];
                                this.fields.splice(index, 1);
                                this.fields.splice(index - 1, 0, item);
                            }
                        },
                        moveDown(index) {
                            if (index < this.fields.length - 1) {
                                let item = this.fields[index];
                                this.fields.splice(index, 1);
                                this.fields.splice(index + 1, 0, item);
                            }
                        }
                    }">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-6">
                            <x-input-label for="name" :value="__('Initiative Name')" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $initiative->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="mb-6">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $initiative->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div class="mb-6">
                            <x-input-label for="status" :value="__('Status')" />
                            <select id="status" name="status" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                                <option value="active" {{ old('status', $initiative->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $initiative->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>

                        <div class="mb-6 border-t pt-6">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-medium text-gray-900">Custom Fields</h3>
                                <button type="button" @click="addField()" class="px-4 py-2 bg-primary-500 text-white rounded-md hover:bg-primary-600 transition">
                                    + Add Field
                                </button>
                            </div>

                            <div class="space-y-4">
                                <template x-for="(field, index) in fields" :key="index">
                                    <div class="border border-gray-200 rounded-lg p-4 bg-gray-50/50">
                                        <div class="flex justify-between items-start mb-4">
                                            <div class="flex items-center gap-2">
                                                <span class="bg-gray-200 text-gray-600 text-xs font-bold px-2 py-1 rounded-full" x-text="index + 1"></span>
                                                <h4 class="text-sm font-semibold text-gray-700">Field Configuration</h4>
                                            </div>
                                            <!-- Sorting Controls -->
                                            <div class="flex items-center space-x-2">
                                                <button type="button" @click="moveUp(index)" :disabled="index === 0" class="p-1 hover:bg-gray-200 rounded disabled:opacity-30 disabled:cursor-not-allowed text-gray-600">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                                </button>
                                                <button type="button" @click="moveDown(index)" :disabled="index === fields.length - 1" class="p-1 hover:bg-gray-200 rounded disabled:opacity-30 disabled:cursor-not-allowed text-gray-600">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Field Label</label>
                                                <input type="text" x-model="field.label" :name="'custom_fields[' + index + '][label]'" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required placeholder="e.g. Phone Number">
                                                
                                                <label class="block text-sm font-medium text-gray-700 mt-3">Description (Optional)</label>
                                                <input type="text" x-model="field.description" :name="'custom_fields[' + index + '][description]'" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm" placeholder="e.g. Please include country code">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Field Type</label>
                                                <select x-model="field.type" :name="'custom_fields[' + index + '][type]'" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                    <option value="text">Text (Short)</option>
                                                    <option value="number">Number</option>
                                                    <option value="textarea">Text (Long)</option>
                                                    <option value="select">Dropdown</option>
                                                    <option value="boolean">Yes/No</option>
                                                    <option value="date">Date</option>
                                                    <option value="date_range">Date Range (Start & End)</option>
                                                    <option value="file">File Upload</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Required?</label>
                                                <div class="mt-2 flex items-center">
                                                    <input type="checkbox" x-model="field.required" :name="'custom_fields[' + index + '][required]'" value="1" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                                                    <span class="ml-2 text-sm text-gray-600">Yes, required</span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4" x-show="field.type === 'select'">
                                            <label class="block text-sm font-medium text-gray-700">Options (comma separated)</label>
                                            <input type="text" x-model="field.options" :name="'custom_fields[' + index + '][options]'" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="Option 1, Option 2, Option 3">
                                        </div>
                                        
                                        <div class="mt-4 flex justify-end border-t border-gray-100 pt-2">
                                            <button type="button" @click="removeField(index)" class="text-red-500 hover:text-red-700 text-sm flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                Delete Field
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 mt-6">
                            <a href="{{ route('initiatives.index') }}" class="text-sm text-gray-600 underline">Cancel</a>
                            <x-primary-button class="bg-primary-500 hover:bg-primary-600">
                                {{ __('Update Initiative') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
