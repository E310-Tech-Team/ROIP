<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create New Initiative') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="{{ route('initiatives.store') }}" method="POST" x-data="{
                        fields: [
                            { label: 'Full Name', description: 'Enter the full name of the participant', type: 'text', required: '1', options: '' }
                        ],
                        addField() {
                            this.fields.push({ label: '', description: '', type: 'text', required: '0', options: '' });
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
                        
                        @if ($errors->any())
                            <div class="mb-4 p-4 text-red-700 bg-red-100 rounded-lg">
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Basic Info -->
                        <div class="mb-4">
                            <x-input-label for="name" :value="__('Initiative Name')" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea name="description" class="block mt-1 w-full border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm">{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <!-- Dynamic Fields Builder -->
                        <div class="mt-8 border-t pt-4">
                            <h3 class="text-lg font-medium text-primary-600 mb-4">Dynamic Custom Fields</h3>
                            <p class="text-sm text-gray-500 mb-4">Define the data Light Bearers need to collect.</p>

                            <template x-for="(field, index) in fields" :key="index">
                                <div class="bg-gray-50 p-4 rounded mb-4 border border-gray-200 relative transition-all duration-300">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="flex items-center gap-2">
                                            <span class="bg-gray-200 text-gray-600 text-xs font-bold px-2 py-1 rounded-full" x-text="index + 1"></span>
                                            <h4 class="text-sm font-semibold text-gray-700">Field Configuration</h4>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="moveUp(index)" :disabled="index === 0" class="p-1 hover:bg-gray-200 rounded disabled:opacity-30 disabled:cursor-not-allowed text-gray-600">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                            </button>
                                            <button type="button" @click="moveDown(index)" :disabled="index === fields.length - 1" class="p-1 hover:bg-gray-200 rounded disabled:opacity-30 disabled:cursor-not-allowed text-gray-600">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </button>
                                            <button type="button" @click="removeField(index)" class="text-red-500 hover:text-red-700 font-bold ml-2">&times;</button>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Label</label>
                                            <input type="text" :name="`custom_fields[${index}][label]`" x-model="field.label" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500" required placeholder="e.g., Phone Number">

                                            <label class="block text-sm font-medium text-gray-700 mt-3">Description (Optional)</label>
                                            <input type="text" :name="`custom_fields[${index}][description]`" x-model="field.description" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm" placeholder="e.g. Please include country code">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Type</label>
                                            <select :name="`custom_fields[${index}][type]`" x-model="field.type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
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
                                            <select :name="`custom_fields[${index}][required]`" x-model="field.required" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                <option value="1">Yes</option>
                                                <option value="0">No</option>
                                            </select>
                                        </div>
                                        <div x-show="field.type === 'select'">
                                            <label class="block text-sm font-medium text-gray-700">Options (comma separated)</label>
                                            <input type="text" :name="`custom_fields[${index}][options]`" x-model="field.options" placeholder="Option 1, Option 2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <button type="button" @click="addField()" class="inline-flex items-center px-4 py-2 bg-primary-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-600 transition">
                                + Add Field
                            </button>
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <x-primary-button class="ml-4 bg-primary-500 hover:bg-primary-600">
                                {{ __('Create Initiative') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
