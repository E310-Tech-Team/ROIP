<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl md:text-2xl text-gray-800 leading-tight">
            {{ $showReporterColumn ? __('Outreach History') : __('My Outreach History') }}
        </h2>
    </x-slot>

    <div class="py-6 md:py-12 pb-24 md:pb-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="filterSystem()">
            
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Advanced Search & Filters Panel -->
            <div class="bg-white rounded-lg shadow-sm mb-6">
                <div class="flex items-center justify-between p-4 border-b border-gray-200">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <h3 class="font-semibold text-gray-900">Search & Filters</h3>
                    </div>
                    <button @click="filtersOpen = !filtersOpen" class="text-gray-500 hover:text-gray-700">
                        <span x-show="!filtersOpen">Show</span>
                        <span x-show="filtersOpen">Hide</span>
                    </button>
                </div>

                <form action="{{ route('outreach.index') }}" method="GET" x-show="filtersOpen" x-transition>
                    <div class="p-6 space-y-6">
                        
                        <!-- Global Search -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">🔍 Global Search</label>
                            <input type="text" 
                                   name="search" 
                                   value="{{ request('search') }}" 
                                   placeholder="Search locations, notes, initiatives, users..."
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            <p class="text-xs text-gray-500 mt-1">Search across locations, notes, initiative names, and user names</p>
                        </div>

                        <!-- Date Range -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                                <input type="date" 
                                       name="date_from" 
                                       value="{{ request('date_from') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                                <input type="date" 
                                       name="date_to" 
                                       value="{{ request('date_to') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="setDateRange('today')" class="px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded-md">Today</button>
                            <button type="button" onclick="setDateRange('week')" class="px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded-md">This Week</button>
                            <button type="button" onclick="setDateRange('month')" class="px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded-md">This Month</button>
                            <button type="button" onclick="setDateRange('quarter')" class="px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 rounded-md">This Quarter</button>
                        </div>

                        <!-- Multiple Initiatives -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Initiatives</label>
                            <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded-md p-3">
                                @foreach($initiatives as $initiative)
                                    <label class="flex items-center">
                                        <input type="checkbox" 
                                               name="initiatives[]" 
                                               value="{{ $initiative->id }}"
                                               {{ in_array($initiative->id, request('initiatives', [])) ? 'checked' : '' }}
                                               class="rounded border-gray-300 text-brand-primary focus:ring-brand-primary">
                                        <span class="ml-2 text-sm">{{ $initiative->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- State and Location -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">State</label>
                                <select name="state_id" 
                                        onchange="this.form.submit()"
                                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                                    <option value="">All States</option>
                                    @foreach($states as $state)
                                        <option value="{{ $state->id }}" {{ request('state_id') == $state->id ? 'selected' : '' }}>
                                            {{ $state->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                                <select name="location_id" 
                                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                                    <option value="">All Locations</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}" {{ request('location_id') == $location->id ? 'selected' : '' }}>
                                            {{ $location->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Souls Saved Range -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Souls Saved (Min)</label>
                                <input type="number" 
                                       name="souls_min" 
                                       value="{{ request('souls_min') }}"
                                       min="0"
                                       placeholder="e.g., 10"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Souls Saved (Max)</label>
                                <input type="number" 
                                       name="souls_max" 
                                       value="{{ request('souls_max') }}"
                                       min="0"
                                       placeholder="e.g., 100"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                        </div>

                        <!-- Attendance Range -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Attendance (Min)</label>
                                <input type="number" 
                                       name="attendance_min" 
                                       value="{{ request('attendance_min') }}"
                                       min="0"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Attendance (Max)</label>
                                <input type="number" 
                                       name="attendance_max" 
                                       value="{{ request('attendance_max') }}"
                                       min="0"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                            </div>
                        </div>

                        @if($canFilterByUser && $users->isNotEmpty())
                            <!-- User Filter -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">User</label>
                                <select name="user_id" 
                                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                                    <option value="">All Users</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }} @if($user->email)({{ $user->email }})@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-between pt-4 border-t">
                            <div class="flex space-x-2">
                                <button type="submit" class="bg-brand-primary text-white px-6 py-2 rounded-md hover:bg-brand-dark-green transition font-semibold">
                                    Apply Filters
                                </button>
                                <a href="{{ route('outreach.index') }}" class="bg-gray-200 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-300 transition font-semibold">
                                    Clear All
                                </a>
                            </div>

                            <!-- Save Filter Button -->
                            <button type="button" @click="showSaveModal = true" class="text-brand-primary hover:text-brand-dark-green font-semibold">
                                💾 Save Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Saved Filter Presets & Active Filters -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4 space-y-3 md:space-y-0">
                <!-- Saved Filters Dropdown -->
                @if($savedFilters->isNotEmpty())
                    <div class="flex items-center space-x-2">
                        <label class="text-sm font-medium text-gray-700">Saved Filters:</label>
                        <select onchange="loadFilter(this.value)" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">Choose a preset...</option>
                            @foreach($savedFilters as $filter)
                                <option value="{{ $filter->id }}">
                                    {{ $filter->name }} {{ $filter->is_default ? '⭐' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Results Count -->
                <div class="text-sm text-gray-600">
                    Showing <strong>{{ $sessions->count() }}</strong> of <strong>{{ $totalCount }}</strong> outreaches
                </div>
            </div>

            <!-- Active Filters Pills -->
            @if(request()->hasAny(['search', 'date_from', 'date_to', 'initiatives', 'state_id', 'location_id', 'souls_min', 'souls_max', 'attendance_min', 'attendance_max', 'user_id']))
                <div class="bg-gray-50 p-3 rounded-lg mb-4 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-700">Active Filters:</span>
                    
                    @if(request('search'))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            Search: "{{ request('search') }}"
                            <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="ml-2 text-blue-600 hover:text-blue-800">×</a>
                        </span>
                    @endif

                    @if(request('date_from') || request('date_to'))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            Date: {{ request('date_from', 'Start') }} → {{ request('date_to', 'End') }}
                            <a href="{{ request()->fullUrlWithQuery(['date_from' => null, 'date_to' => null]) }}" class="ml-2 text-green-600 hover:text-green-800">×</a>
                        </span>
                    @endif

                    @if(request('initiatives'))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                            {{ count(request('initiatives')) }} Initiative(s)
                            <a href="{{ request()->fullUrlWithQuery(['initiatives' => null]) }}" class="ml-2 text-purple-600 hover:text-purple-800">×</a>
                        </span>
                    @endif

                    <a href="{{ route('outreach.index') }}" class="text-xs text-red-600 hover:text-red-800 font-semibold">Clear All</a>
                </div>
            @endif

            <!-- Outreach Sessions Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 md:p-6">
                    @if($sessions->isEmpty())
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No outreach sessions found</h3>
                            <p class="mt-1 text-sm text-gray-500">Try adjusting your filters or start recording outreach sessions.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        @if($showReporterColumn)
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reporter</th>
                                        @endif
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Initiative</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls Saved</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Attendance</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($sessions as $session)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $session->created_at->format('M d, Y') }}
                                            </td>
                                            @if($showReporterColumn)
                                                <td class="px-4 py-4 text-sm text-gray-900">
                                                    <div class="font-medium">{{ $session->user->name ?? 'N/A' }}</div>
                                                    @if($session->user?->email)
                                                        <div class="text-xs text-gray-500">{{ $session->user->email }}</div>
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="px-4 py-4 text-sm text-gray-900">
                                                {{ $session->initiative->name ?? 'N/A' }}
                                            </td>
                                            <td class="px-4 py-4 text-sm text-gray-900">
                                                {{ $session->location->name ?? 'N/A' }}
                                                @if($session->reportState || ($session->location && $session->location->state))
                                                    <span class="text-xs text-gray-500">({{ $session->reportState->name ?? $session->location->state->name }})</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-brand-primary">
                                                {{ $session->souls_saved }}
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $session->attendance ?? '-' }}
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm">
                                                <div class="flex items-center gap-3">
                                                    <a href="{{ route('outreach.show', $session) }}" class="text-brand-primary hover:text-brand-dark-green font-semibold">
                                                        View Details
                                                    </a>
                                                    @can('delete', $session)
                                                        <form method="POST" action="{{ route('outreach.destroy', $session) }}" onsubmit="return confirm('Delete this outreach report? This can be restored only from the database.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-red-600 hover:text-red-800 font-semibold">
                                                                Delete
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-4">
                            {{ $sessions->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Save Filter Modal -->
            <div x-show="showSaveModal" 
                 x-cloak
                 class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
                 @click.self="showSaveModal = false">
                <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                    <h3 class="text-lg font-semibold mb-4">Save Filter Preset</h3>
                    <form method="POST" action="{{ route('filter-presets.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preset Name</label>
                            <input type="text" 
                                   name="name" 
                                   required
                                   placeholder="e.g., High Impact Campus Events"
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        </div>

                        <div class="mb-4">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_default" value="1" class="rounded border-gray-300 text-brand-primary focus:ring-brand-primary">
                                <span class="ml-2 text-sm">Set as default filter</span>
                            </label>
                        </div>

                        <!-- Hidden fields for current filters -->
                        <input type="hidden" name="filters[search]" value="{{ request('search') }}">
                        <input type="hidden" name="filters[date_from]" value="{{ request('date_from') }}">
                        <input type="hidden" name="filters[date_to]" value="{{ request('date_to') }}">
                        @foreach(request('initiatives', []) as $initId)
                            <input type="hidden" name="filters[initiatives][]" value="{{ $initId }}">
                        @endforeach
                        <input type="hidden" name="filters[state_id]" value="{{ request('state_id') }}">
                        <input type="hidden" name="filters[location_id]" value="{{ request('location_id') }}">
                        <input type="hidden" name="filters[souls_min]" value="{{ request('souls_min') }}">
                        <input type="hidden" name="filters[souls_max]" value="{{ request('souls_max') }}">
                        <input type="hidden" name="filters[attendance_min]" value="{{ request('attendance_min') }}">
                        <input type="hidden" name="filters[attendance_max]" value="{{ request('attendance_max') }}">
                        <input type="hidden" name="filters[user_id]" value="{{ request('user_id') }}">

                        <div class="flex justify-end space-x-3">
                            <button type="button" @click="showSaveModal = false" class="px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 bg-brand-primary text-white rounded-md hover:bg-brand-dark-green">
                                Save Preset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function filterSystem() {
            return {
                filtersOpen: {{ request()->hasAny(['search', 'date_from', 'initiatives', 'state_id', 'souls_min']) ? 'true' : 'false' }},
                showSaveModal: false
            }
        }

        function setDateRange(range) {
            const today = new Date();
            let from, to = today.toISOString().split('T')[0];
            
            switch(range) {
                case 'today':
                    from = to;
                    break;
                case 'week':
                    from = new Date(today.setDate(today.getDate() - today.getDay())).toISOString().split('T')[0];
                    break;
                case 'month':
                    from = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
                    break;
                case 'quarter':
                    const quarter = Math.floor(today.getMonth() / 3);
                    from = new Date(today.getFullYear(), quarter * 3, 1).toISOString().split('T')[0];
                    break;
            }
            
            document.querySelector('input[name="date_from"]').value = from;
            document.querySelector('input[name="date_to"]').value = to;
        }

        function loadFilter(filterId) {
            if (!filterId) return;
            
            fetch(`/filter-presets/${filterId}/load`)
                .then(r => r.json())
                .then(filters => {
                    // Build URL with filter parameters
                    const params = new URLSearchParams();
                    Object.entries(filters).forEach(([key, value]) => {
                        if (Array.isArray(value)) {
                            value.forEach(v => params.append(`${key}[]`, v));
                        } else if (value) {
                            params.append(key, value);
                        }
                    });
                    window.location.href = `{{ route('outreach.index') }}?${params.toString()}`;
                });
        }
    </script>
    @endpush
</x-app-layout>
