<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-center bg-white p-4 rounded-lg shadow-sm">
            <h2 class="font-semibold text-xl text-brand-dark-text leading-tight mb-4 md:mb-0">
                {{ __('Impact Reports & Analytics') }}
            </h2>
            
            <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <!-- Date Filters -->
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" 
                           class="form-input rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" 
                           class="form-input rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">User State</label>
                    <select name="user_state_of_residence" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        @foreach($filterOptions['states'] as $state)
                            <option value="{{ $state }}" @selected(request('user_state_of_residence') === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Account Type</label>
                    <select name="account_type" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        @foreach($filterOptions['account_types'] as $accountType)
                            <option value="{{ $accountType }}" @selected(request('account_type') === $accountType)>{{ ucfirst($accountType) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Member</label>
                    <select name="is_rccg_member" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        <option value="1" @selected(request('is_rccg_member') === '1')>Yes</option>
                        <option value="0" @selected(request('is_rccg_member') === '0')>No</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Region</label>
                    <select name="rccg_region_id" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        @foreach($filterOptions['rccg_regions'] as $region)
                            <option value="{{ $region->id }}" @selected((string) request('rccg_region_id') === (string) $region->id)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">RCCG Province</label>
                    <select name="rccg_province_id" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        @foreach($filterOptions['rccg_provinces'] as $province)
                            <option value="{{ $province->id }}" @selected((string) request('rccg_province_id') === (string) $province->id)>{{ $province->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Denomination</label>
                    <select name="denomination" class="form-select rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring focus:ring-brand-primary/20">
                        <option value="">All</option>
                        @foreach($filterOptions['denominations'] as $denomination)
                            <option value="{{ $denomination }}" @selected(request('denomination') === $denomination)>{{ $denomination }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit Filter -->
                <button type="submit" class="bg-brand-primary text-white px-4 py-2 rounded-md hover:bg-brand-dark-green transition shadow text-sm font-semibold">
                    Filter
                </button>

                <!-- Exports -->
                <div class="flex gap-2 ml-2 pl-2 border-l border-gray-200">
                    <a href="{{ route('reports.export.pdf', request()->query()) }}" class="flex items-center gap-2 bg-red-600 text-white px-3 py-2 rounded-md hover:bg-red-700 transition shadow text-sm font-semibold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        PDF
                    </a>
                    <a href="{{ route('reports.export.csv', request()->query()) }}" class="flex items-center gap-2 bg-green-600 text-white px-3 py-2 rounded-md hover:bg-green-700 transition shadow text-sm font-semibold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        CSV
                    </a>
                </div>
            </form>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-primary-500">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Attendance</div>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_attendance']) }}</div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-gold">
                    <div class="text-sm font-medium text-gray-500 uppercase">Souls Saved</div>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_souls']) }}</div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-500">
                    <div class="text-sm font-medium text-gray-500 uppercase">Rededications</div>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_rededications']) }}</div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-orange-500">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Sessions</div>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_sessions']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Outreach Trend Chart -->
                <div class="bg-white p-6 rounded-xl shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-6 italic">Monthly Outreach Trend</h3>
                    <div class="h-80">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- Initiative Performance Chart -->
                <div class="bg-white p-6 rounded-xl shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-6 italic">Initiative Breakdown</h3>
                    <div class="h-80">
                        <canvas id="initiativeChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Table -->
            <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-xl">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Initiative Statistics Summary</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Initiative</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Total Attendance</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Souls Saved</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Conversion Rate</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($initiativeStats as $item)
                                    <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="window.location='{{ route('reports.initiative', $item->id) }}'">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-brand-primary hover:underline">{{ $item->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">{{ number_format($item->attendance) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-primary-600 font-semibold">{{ number_format($item->souls) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                            @php 
                                                $rate = $item->attendance > 0 ? ($item->souls / $item->attendance) * 100 : 0;
                                            @endphp
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $rate > 20 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                                {{ number_format($rate, 1) }}%
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-4 text-center text-gray-500">No data available for this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Trend Chart
            const trendCtx = document.getElementById('trendChart').getContext('2d');
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($trendData->pluck('month')->map(fn($m) => date('M', strtotime($m . '-01')))) !!},
                    datasets: [{
                        label: 'Attendance',
                        data: {!! json_encode($trendData->pluck('attendance')) !!},
                        borderColor: '#006400',
                        backgroundColor: 'rgba(0, 100, 0, 0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Souls Saved',
                        data: {!! json_encode($trendData->pluck('souls')) !!},
                        borderColor: '#D4AF37',
                        backgroundColor: 'rgba(212, 175, 55, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });

            // Initiative Chart
            const initCtx = document.getElementById('initiativeChart').getContext('2d');
            new Chart(initCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($initiativeStats->pluck('name')) !!},
                    datasets: [{
                        label: 'Souls Saved',
                        data: {!! json_encode($initiativeStats->pluck('souls')) !!},
                        backgroundColor: '#D4AF37',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
