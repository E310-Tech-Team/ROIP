@props([
    'options' => [],
    'selected' => [],
    'name' => '',
    'placeholder' => 'Select options...'
])

<div
    x-data="{
        open: false,
        search: '',
        options: @js($options),
        selected: @js($selected).map(id => String(id)),
        get filteredOptions() {
            if (!this.search) return this.options;
            return this.options.filter(opt => opt.name.toLowerCase().includes(this.search.toLowerCase()));
        },
        get selectedLabels() {
            return this.options
                .filter(opt => this.selected.includes(String(opt.id)))
                .map(opt => opt.name);
        },
        toggle(id) {
            id = String(id);
            if (this.selected.includes(id)) {
                this.selected = this.selected.filter(i => i !== id);
            } else {
                this.selected.push(id);
            }
        },
        isSelected(id) {
            return this.selected.includes(String(id));
        }
    }"
    class="relative"
    @click.away="open = false"
>
    {{-- Hidden Select for Form Submission --}}
    <select name="{{ $name }}" multiple class="hidden">
        <template x-for="id in selected" :key="id">
            <option :value="id" selected></option>
        </template>
    </select>

    {{-- Trigger --}}
    <button
        @click="open = !open"
        type="button"
        class="w-full bg-white border border-gray-300 rounded-md shadow-sm pl-3 pr-10 py-2 text-left cursor-default focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary sm:text-sm"
    >
        <span class="block truncate text-gray-700" x-text="selectedLabels.length ? selectedLabels.join(', ') : '{{ $placeholder }}'"></span>
        <span class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor">
                <path d="M7 7l3-3 3 3m0 6l-3 3-3-3" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </span>
    </button>

    {{-- Dropdown --}}
    <div
        x-show="open"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="absolute mt-1 w-full rounded-md bg-white shadow-lg z-50 border border-gray-200"
        style="display: none;"
    >
        {{-- Search --}}
        <div class="p-2 border-b border-gray-100">
            <input
                x-model="search"
                type="text"
                class="block w-full text-sm border-gray-300 rounded-md focus:ring-brand-primary focus:border-brand-primary"
                placeholder="Search initiatives..."
                @click.stop
            >
        </div>

        {{-- Options List --}}
        <ul class="max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm">
            <template x-for="option in filteredOptions" :key="option.id">
                <li
                    @click="toggle(option.id)"
                    class="text-gray-900 cursor-default select-none relative py-2 pl-3 pr-9 hover:bg-brand-primary hover:text-white group"
                >
                    <span
                        x-text="option.name"
                        :class="isSelected(option.id) ? 'font-semibold' : 'font-normal'"
                        class="block truncate"
                    ></span>

                    <span
                        x-show="isSelected(option.id)"
                        class="absolute inset-y-0 right-0 flex items-center pr-4 group-hover:text-white text-brand-primary"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </li>
            </template>
            <li x-show="filteredOptions.length === 0" class="text-gray-500 py-2 px-3 text-sm italic">
                No results found.
            </li>
        </ul>
    </div>
</div>
