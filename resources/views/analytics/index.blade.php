<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-xl md:text-2xl text-gray-800 leading-tight">
                        {{ __('Analytics') }}
                    </h2>
                    <p class="text-xs md:text-sm text-gray-500">
                        {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}
                        <span class="mx-2 text-gray-300">|</span>
                        Compared to {{ $prevStartDate->format('M d, Y') }} - {{ $prevEndDate->format('M d, Y') }}
                    </p>
                </div>
            </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('analyticsFilters', () => ({
                rccgRegionId: @js(request("rccg_region_id", $filters["rccg_region_id"] ?? "")),
                rccgProvinceId: @js(request("rccg_province_id", $filters["rccg_province_id"] ?? "")),
                rccgProvinces: @js($rccgProvinces ?? []),
                get filteredRccgProvinces() {
                    const rid = String(this.rccgRegionId || "");
                    return this.rccgProvinces.filter(p => String(p.rccg_region_id) === rid);
                }
            }));
        });
    </script>

    <form
        method="GET"
        action="{{ route('analytics.index') }}"
        class="bg-white/80 backdrop-blur rounded-xl border border-gray-200 shadow-sm p-4"
        x-data="analyticsFilters"
    >
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Start Date</label>
                        <input
                            type="date"
                            name="start_date"
                            value="{{ request('start_date', $startDate->format('Y-m-d')) }}"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">End Date</label>
                        <input
                            type="date"
                            name="end_date"
                            value="{{ request('end_date', $endDate->format('Y-m-d')) }}"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Time Grain</label>
                        <select
                            name="grain"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                            <option value="day" {{ ($filters['grain'] ?? 'month') === 'day' ? 'selected' : '' }}>Day</option>
                            <option value="week" {{ ($filters['grain'] ?? 'month') === 'week' ? 'selected' : '' }}>Week</option>
                            <option value="month" {{ ($filters['grain'] ?? 'month') === 'month' ? 'selected' : '' }}>Month</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Account Type</label>
                        <select
                            name="account_type"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                            <option value="">All</option>
                            <option value="individual" {{ ($filters['account_type'] ?? '') === 'individual' ? 'selected' : '' }}>Individual</option>
                            <option value="group" {{ ($filters['account_type'] ?? '') === 'group' ? 'selected' : '' }}>Group</option>
                            <option value="church" {{ ($filters['account_type'] ?? '') === 'church' ? 'selected' : '' }}>Church</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Initiatives</label>
                        <x-multi-select
                            name="initiative_ids[]"
                            :options="$availableInitiatives->map(fn($i) => ['id' => $i->id, 'name' => $i->name])"
                            :selected="$filters['initiative_ids'] ?? []"
                            placeholder="All initiatives"
                        />
                    </div>

	                    <div>
	                        <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Member</label>
	                        <select
	                            name="is_rccg_member"
	                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
	                        >
	                            <option value="">All</option>
	                            <option value="1" {{ ($filters['is_rccg_member'] ?? null) === true ? 'selected' : '' }}>RCCG</option>
	                            <option value="0" {{ ($filters['is_rccg_member'] ?? null) === false ? 'selected' : '' }}>Non-RCCG</option>
	                        </select>
	                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Region</label>
                        <select
                            name="rccg_region_id"
                            x-model="rccgRegionId"
                            @change="rccgProvinceId=''"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                            <option value="">All</option>
                            @foreach($rccgRegions as $region)
                                <option value="{{ $region->id }}">{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Province</label>
                        <select
                            name="rccg_province_id"
                            x-model="rccgProvinceId"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                            <option value="">All</option>
                            <template x-for="p in filteredRccgProvinces" :key="p.id">
                                <option :value="p.id" x-text="p.name"></option>
                            </template>
                        </select>
                    </div>

	                    @if($user->hasRole(\App\Models\Role::SUPER_ADMIN) || $user->hasRole(\App\Models\Role::INITIATIVE_ADMIN))
	                        <div>
	                            <label class="block text-xs font-semibold text-gray-500 mb-1">Outreach State</label>
	                            <select
	                                name="state_id"
	                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
	                            >
	                                <option value="">All</option>
	                                @foreach($availableStates as $state)
	                                    <option value="{{ $state->id }}" {{ (string) ($filters['state_id'] ?? '') === (string) $state->id ? 'selected' : '' }}>
	                                        {{ $state->name }}
	                                    </option>
	                                @endforeach
	                            </select>
	                        </div>
	                    @endif

	                    <div>
	                        <label class="block text-xs font-semibold text-gray-500 mb-1">Location</label>
	                        <select
	                            name="location_id"
	                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
	                            {{ $availableLocations->count() ? '' : 'disabled' }}
	                        >
	                            <option value="">{{ $availableLocations->count() ? 'All' : 'Select state first' }}</option>
	                            @foreach($availableLocations as $loc)
	                                <option value="{{ $loc->id }}" {{ (string) ($filters['location_id'] ?? '') === (string) $loc->id ? 'selected' : '' }}>
	                                    {{ $loc->name }}
	                                </option>
	                            @endforeach
	                        </select>
	                    </div>

	                    <div>
	                        <label class="block text-xs font-semibold text-gray-500 mb-1">User</label>
	                        <select
	                            name="user_id"
	                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
	                        >
	                            <option value="">All</option>
	                            @foreach($availableUsers as $u)
	                                <option value="{{ $u->id }}" {{ (string) ($filters['user_id'] ?? '') === (string) $u->id ? 'selected' : '' }}>
	                                    {{ $u->name }} ({{ $u->email }})
	                                </option>
	                            @endforeach
	                        </select>
	                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Min Attendance</label>
                        <input
                            type="number"
                            name="min_attendance"
                            min="0"
                            value="{{ request('min_attendance', $filters['min_attendance'] ?? '') }}"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Min Souls</label>
                        <input
                            type="number"
                            name="min_souls"
                            min="0"
                            value="{{ request('min_souls', $filters['min_souls'] ?? '') }}"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary"
                        >
                    </div>
                </div>

                <div class="mt-4 flex flex-col sm:flex-row gap-2 sm:items-center sm:justify-end">
                    <a
                        href="{{ route('analytics.index') }}"
                        class="inline-flex justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
                    >
                        Reset
                    </a>
                    <button
                        type="submit"
                        class="inline-flex justify-center rounded-md bg-brand-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-dark-green"
                    >
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>
    </x-slot>

    <div class="py-6 md:py-10 pb-24 md:pb-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

	            <!-- KPI Cards -->
	            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
	                @foreach($kpiCards as $c)
	                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
	                        <div class="flex items-start justify-between gap-3">
	                            <div class="min-w-0">
	                                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $c['label'] }}</div>
	                                <div class="mt-2 text-2xl font-bold text-gray-900 truncate">
	                                    @if(($c['type'] ?? 'int') === 'pct1')
	                                        {{ number_format((float) ($kpis[$c['key']]['value'] ?? 0), 1) }}%
	                                    @elseif(($c['type'] ?? 'int') === 'num1')
	                                        {{ number_format((float) ($kpis[$c['key']]['value'] ?? 0), 1) }}
	                                    @else
	                                        {{ number_format((int) ($kpis[$c['key']]['value'] ?? 0)) }}
	                                    @endif
	                                </div>
	                            </div>
	                            <div class="flex-shrink-0">
	                                <div class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold {{ ((float) ($kpis[$c['key']]['delta_pct'] ?? 0)) >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
	                                    <span>{{ ((float) ($kpis[$c['key']]['delta_pct'] ?? 0)) >= 0 ? '▲' : '▼' }}</span>
	                                    <span>{{ number_format(abs((float) ($kpis[$c['key']]['delta_pct'] ?? 0)), 1) }}%</span>
	                                </div>
	                                <div class="mt-1 text-[11px] text-gray-400 text-right">vs prev</div>
	                            </div>
	                        </div>
	                    </div>
	                @endforeach

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Active Reporters</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($activeReporters) }}</div>
                    <div class="mt-1 text-xs text-gray-400">Unique users who submitted sessions</div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">New Reporters</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($newReporters) }}</div>
                    <div class="mt-1 text-xs text-gray-400">First submission in this period</div>
                </div>
            </div>

            <!-- Trends -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Trends</h3>
                        <div class="text-xs text-gray-400">Souls / Attendance / Sessions</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Conversion Trend</h3>
                        <div class="text-xs text-gray-400">Souls / Attendance</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="conversionChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Initiative + Geo -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Initiative Performance</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="initiativeChart"></canvas>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">Initiative</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Attendance</th>
                                    <th class="text-right py-2 px-3">Souls</th>
                                    <th class="text-right py-2 pl-3">Conv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($initiativeStats as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3 font-medium text-gray-900">{{ $row['name'] }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['attendance']) }}</td>
                                        <td class="py-2 px-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                        <td class="py-2 pl-3 text-right text-gray-700">{{ number_format($row['conversion_rate'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Geography</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="geoChart"></canvas>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">Area</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Attendance</th>
                                    <th class="text-right py-2 px-3">Souls</th>
                                    <th class="text-right py-2 pl-3">Conv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($geoStats as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3 font-medium text-gray-900">{{ $row['label'] }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['attendance']) }}</td>
                                        <td class="py-2 px-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                        <td class="py-2 pl-3 text-right text-gray-700">{{ number_format($row['conversion_rate'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RCCG + Account Type -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">RCCG vs Non-RCCG</h3>
                        <div class="text-xs text-gray-400">Souls share</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="rccgSplitChart"></canvas>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">Group</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Attendance</th>
                                    <th class="text-right py-2 pl-3">Souls</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($rccgSplit as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3 font-medium text-gray-900">{{ $row['label'] }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['attendance']) }}</td>
                                        <td class="py-2 pl-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Account Type</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="accountTypeChart"></canvas>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">Type</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Attendance</th>
                                    <th class="text-right py-2 px-3">Souls</th>
                                    <th class="text-right py-2 pl-3">Conv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($accountTypeStats as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3 font-medium text-gray-900">{{ strtoupper($row['account_type']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['attendance']) }}</td>
                                        <td class="py-2 px-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                        <td class="py-2 pl-3 text-right text-gray-700">{{ number_format($row['conversion_rate'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RCCG Directory -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">RCCG Regions</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4" style="height: 320px;">
                        <canvas id="rccgRegionChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Top RCCG Provinces</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">Province</th>
                                    <th class="text-left py-2 px-3">Region</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Souls</th>
                                    <th class="text-right py-2 pl-3">Conv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($rccgProvinceStats as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3 font-medium text-gray-900">{{ $row['name'] }}</td>
                                        <td class="py-2 px-3 text-gray-700">{{ $row['region_name'] ?? '' }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                        <td class="py-2 pl-3 text-right text-gray-700">{{ number_format($row['conversion_rate'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Performers + Data Quality -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Top Performers</h3>
                        <div class="text-xs text-gray-400">Top by souls</div>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="text-left py-2 pr-3">User</th>
                                    <th class="text-right py-2 px-3">Sessions</th>
                                    <th class="text-right py-2 px-3">Attendance</th>
                                    <th class="text-right py-2 px-3">Souls</th>
                                    <th class="text-right py-2 pl-3">Conv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($topPerformers as $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2 pr-3">
                                            <div class="font-medium text-gray-900">{{ $row['name'] }}</div>
                                            <div class="text-xs text-gray-400">{{ $row['email'] }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['sessions']) }}</td>
                                        <td class="py-2 px-3 text-right text-gray-700">{{ number_format($row['attendance']) }}</td>
                                        <td class="py-2 px-3 text-right font-semibold text-brand-primary">{{ number_format($row['souls']) }}</td>
                                        <td class="py-2 pl-3 text-right text-gray-700">{{ number_format($row['conversion_rate'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Data Quality</h3>
                        <div class="text-xs text-gray-400">{{ number_format($dataQuality['sessions'] ?? 0) }} sessions</div>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between text-sm">
                            <div class="text-gray-700 font-medium">Notes Filled</div>
                            <div class="text-gray-500">{{ number_format($dataQuality['with_notes_pct'] ?? 0, 1) }}%</div>
                        </div>
                        <div class="mt-2 h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-2 bg-brand-primary" style="width: {{ min(100, max(0, (float) ($dataQuality['with_notes_pct'] ?? 0))) }}%"></div>
                        </div>
                        <div class="mt-2 text-xs text-gray-400">
                            {{ number_format($dataQuality['with_notes'] ?? 0) }} of {{ number_format($dataQuality['sessions'] ?? 0) }}
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between text-sm">
                            <div class="text-gray-700 font-medium">Custom Fields Used</div>
                            <div class="text-gray-500">{{ number_format($dataQuality['with_custom_pct'] ?? 0, 1) }}%</div>
                        </div>
                        <div class="mt-2 h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-2 bg-gold" style="width: {{ min(100, max(0, (float) ($dataQuality['with_custom_pct'] ?? 0))) }}%"></div>
                        </div>
                        <div class="mt-2 text-xs text-gray-400">
                            {{ number_format($dataQuality['with_custom'] ?? 0) }} of {{ number_format($dataQuality['sessions'] ?? 0) }}
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
        <script>
            const timeSeries = @js($timeSeries ?? []);
            const initiativeStats = @js($initiativeStats ?? []);
            const geoStats = @js($geoStats ?? []);
            const rccgSplit = @js($rccgSplit ?? []);
            const rccgRegionStats = @js($rccgRegionStats ?? []);
            const accountTypeStats = @js($accountTypeStats ?? []);

            const labels = timeSeries.map(r => r.bucket);
            const souls = timeSeries.map(r => r.souls);
            const attendance = timeSeries.map(r => r.attendance);
            const sessions = timeSeries.map(r => r.sessions);
            const conversion = timeSeries.map(r => r.conversion_rate);

            const ctxTrend = document.getElementById('trendChart');
            if (ctxTrend) {
                new Chart(ctxTrend, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Souls',
                                data: souls,
                                borderColor: '#006400',
                                backgroundColor: 'rgba(0,100,0,0.10)',
                                tension: 0.35,
                                fill: true,
                            },
                            {
                                label: 'Attendance',
                                data: attendance,
                                borderColor: '#D4AF37',
                                backgroundColor: 'rgba(212,175,55,0.10)',
                                tension: 0.35,
                                fill: true,
                            },
                            {
                                label: 'Sessions',
                                data: sessions,
                                borderColor: '#2C3E50',
                                backgroundColor: 'rgba(44,62,80,0.06)',
                                tension: 0.35,
                                fill: true,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                        },
                        scales: {
                            y: { beginAtZero: true },
                        },
                    },
                });
            }

            const ctxConv = document.getElementById('conversionChart');
            if (ctxConv) {
                new Chart(ctxConv, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Conversion %',
                                data: conversion,
                                borderColor: '#3B82F6',
                                backgroundColor: 'rgba(59,130,246,0.10)',
                                tension: 0.35,
                                fill: true,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => `${ctx.parsed.y.toFixed(1)}%`,
                                },
                            },
                        },
                        scales: {
                            y: { beginAtZero: true },
                        },
                    },
                });
            }

            const ctxInit = document.getElementById('initiativeChart');
            if (ctxInit) {
                const initLabels = initiativeStats.slice(0, 12).map(r => r.name);
                const initSouls = initiativeStats.slice(0, 12).map(r => r.souls);
                new Chart(ctxInit, {
                    type: 'bar',
                    data: {
                        labels: initLabels,
                        datasets: [{
                            label: 'Souls',
                            data: initSouls,
                            backgroundColor: '#006400',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } },
                    },
                });
            }

            const ctxGeo = document.getElementById('geoChart');
            if (ctxGeo) {
                const geoLabels = geoStats.map(r => r.label);
                const geoSouls = geoStats.map(r => r.souls);
                new Chart(ctxGeo, {
                    type: 'bar',
                    data: {
                        labels: geoLabels,
                        datasets: [{
                            label: 'Souls',
                            data: geoSouls,
                            backgroundColor: '#D4AF37',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { maxRotation: 0, autoSkip: true } },
                            y: { beginAtZero: true },
                        },
                    },
                });
            }

            const ctxRccgSplit = document.getElementById('rccgSplitChart');
            if (ctxRccgSplit) {
                new Chart(ctxRccgSplit, {
                    type: 'doughnut',
                    data: {
                        labels: rccgSplit.map(r => r.label),
                        datasets: [{
                            data: rccgSplit.map(r => r.souls),
                            backgroundColor: ['#006400', '#6B7280'],
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                    },
                });
            }

            const ctxAcct = document.getElementById('accountTypeChart');
            if (ctxAcct) {
                new Chart(ctxAcct, {
                    type: 'bar',
                    data: {
                        labels: accountTypeStats.map(r => String(r.account_type || '').toUpperCase()),
                        datasets: [{
                            label: 'Souls',
                            data: accountTypeStats.map(r => r.souls),
                            backgroundColor: '#1a4d2e',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } },
                    },
                });
            }

            const ctxRccgRegion = document.getElementById('rccgRegionChart');
            if (ctxRccgRegion) {
                new Chart(ctxRccgRegion, {
                    type: 'bar',
                    data: {
                        labels: rccgRegionStats.map(r => r.name),
                        datasets: [{
                            label: 'Souls',
                            data: rccgRegionStats.map(r => r.souls),
                            backgroundColor: '#006400',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { maxRotation: 0, autoSkip: true } },
                            y: { beginAtZero: true },
                        },
                    },
                });
            }
        </script>
    @endpush
</x-app-layout>
