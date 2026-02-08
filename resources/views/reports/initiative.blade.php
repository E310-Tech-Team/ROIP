<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-center bg-white p-4 rounded-lg shadow-sm">
            <div>
                <a href="{{ route('reports.index') }}" class="text-sm text-gray-500 hover:text-brand-primary mb-1 inline-block">&larr; Back to All Reports</a>
                <h2 class="font-semibold text-xl text-brand-dark-text leading-tight">
                    {{ $initiative->name }} Report
                </h2>
                <div class="flex gap-2 mt-2">
                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">{{ $initiative->status }}</span>
                </div>
            </div>
            
            <form action="{{ route('reports.initiative', $initiative->id) }}" method="GET" class="flex flex-wrap items-end gap-3 mt-4 md:mt-0">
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
                    <div class="text-sm font-medium text-gray-500 uppercase">Sessions Count</div>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total_sessions']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Trend Chart -->
                <div class="bg-white p-6 rounded-xl shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-6 italic">Performance Over Time</h3>
                    <div class="h-80">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- State Breakdown -->
                <div class="bg-white p-6 rounded-xl shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-6 italic">Top 10 States by Impact</h3>
                    <div class="overflow-y-auto h-80">
                         <table class="min-w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">State</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Attendance</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Souls</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($stateStats as $state)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $state->name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 text-right">{{ number_format($state->attendance) }}</td>
                                        <td class="px-4 py-2 text-sm text-gold-600 font-bold text-right">{{ number_format($state->souls) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-4 text-center text-sm text-gray-500">No Location data available.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Sessions for this Initiative -->
            <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-xl">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Sessions</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Location</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Reported By</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Attendance</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Souls</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($recentSessions as $session)
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $session->created_at->format('M d, Y') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ $session->location->name ?? 'N/A' }} 
                                            <span class="text-gray-400 text-xs">({{ $session->location->state->name ?? 'Unknown State' }})</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $session->user->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">{{ number_format($session->attendance) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gold-600 font-bold">{{ number_format($session->souls_saved) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No recent activity found.</td>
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
        });
    </script>
    @endpush
</x-app-layout>
