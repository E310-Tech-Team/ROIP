<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col space-y-4">
            <h2 class="font-semibold text-xl md:text-2xl text-gray-800 leading-tight">
                {{ __('Analytics Dashboard') }}
            </h2>
            
            <!-- Date Range Filter -->
            <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
                <div class="flex items-center gap-2 flex-1">
                    <input type="date" name="start_date" value="{{ request('start_date', $startDate->format('Y-m-d')) }}" 
                           class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary">
                    <span class="text-gray-500 text-sm">to</span>
                    <input type="date" name="end_date" value="{{ request('end_date', $endDate->format('Y-m-d')) }}" 
                           class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-brand-primary focus:ring-brand-primary">
                </div>
                <button type="submit" class="bg-brand-primary text-white px-4 py-2 rounded-md hover:bg-brand-dark-green transition text-sm font-semibold whitespace-nowrap">
                    Update
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-6 md:py-12 pb-24 md:pb-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4 md:space-y-6">
            
            <!-- Enhanced Metrics Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                <!-- Monthly Outreach Growth -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 md:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs md:text-sm font-medium text-gray-500">Monthly Growth</p>
                            <p class="text-2xl md:text-3xl font-bold text-gray-900 mt-2">
                                {{ number_format($growthRate, 1) }}%
                            </p>
                            <p class="text-xs text-gray-500 mt-1">vs last month</p>
                        </div>
                        <div class="h-12 w-12 md:h-16 md:w-16 rounded-full {{ $growthRate >= 0 ? 'bg-green-100' : 'bg-red-100' }} flex items-center justify-center flex-shrink-0">
                            @if($growthRate >= 0)
                                <svg class="w-6 h-6 md:w-8 md:h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            @else
                                <svg class="w-6 h-6 md:w-8 md:h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path>
                                </svg>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Quarterly Growth -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 md:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs md:text-sm font-medium text-gray-500">Quarterly Growth</p>
                            <p class="text-2xl md:text-3xl font-bold text-gray-900 mt-2">
                                {{ number_format($quarterlyGrowth, 1) }}%
                            </p>
                            <p class="text-xs text-gray-500 mt-1">vs last quarter</p>
                        </div>
                        <div class="h-12 w-12 md:h-16 md:w-16 rounded-full {{ $quarterlyGrowth >= 0 ? 'bg-purple-100' : 'bg-red-100' }} flex items-center justify-center flex-shrink-0">
                            @if($quarterlyGrowth >= 0)
                                <svg class="w-6 h-6 md:w-8 md:h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            @else
                                <svg class="w-6 h-6 md:w-8 md:h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path>
                                </svg>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Conversion Rate -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 md:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs md:text-sm font-medium text-gray-500">Conversion Rate</p>
                            <p class="text-2xl md:text-3xl font-bold text-gray-900 mt-2">
                                {{ $conversionRate->total_attendance > 0 ? number_format(($conversionRate->total_souls / $conversionRate->total_attendance) * 100, 1) : 0 }}%
                            </p>
                            <p class="text-xs text-gray-500 mt-1">souls / attendance</p>
                        </div>
                        <div class="h-12 w-12 md:h-16 md:w-16 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 md:w-8 md:h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Avg Souls per Session -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 md:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs md:text-sm font-medium text-gray-500">Avg per Session</p>
                            <p class="text-2xl md:text-3xl font-bold text-gray-900 mt-2">
                                {{ number_format($conversionRate->avg_souls_per_session ?? 0, 1) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">souls saved</p>
                        </div>
                        <div class="h-12 w-12 md:h-16 md:w-16 rounded-full bg-yellow-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 md:w-8 md:h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Monthly Trends Chart -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 md:p-6">
                    <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4">Monthly Trends</h3>
                    <div class="relative" style="min-height: 300px; height: 350px; max-height: 400px;">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Initiative Performance & Geographic Distribution -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
                <!-- Initiative Performance -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4">Initiative Performance</h3>
                        <div class="relative" style="min-height: 280px; height: 300px; max-height: 350px;">
                            <canvas id="initiativeChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Geographic Distribution -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4">Geographic Distribution</h3>
                        <div class="relative" style="min-height: 280px; height: 300px; max-height: 350px;">
                            <canvas id="geoChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Insights & Geographic Details -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
                <!-- Day of Week Performance -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4">Best Days for Outreach</h3>
                        <div class="relative" style="min-height: 280px; height: 300px; max-height: 350px;">
                            <canvas id="dayOfWeekChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Geographic Breakdown Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-900 mb-4">State Performance</h3>
                        <div class="overflow-y-auto" style="max-height: 250px;">
                            <table class="min-w-full">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">State</th>
                                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Sessions</th>
                                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse($geoDistribution as $state)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-sm font-medium text-gray-900">{{ $state->state_name }}</td>
                                            <td class="px-3 py-2 text-sm text-gray-600 text-right">{{ number_format($state->outreach_count) }}</td>
                                            <td class="px-3 py-2 text-sm font-bold text-brand-primary text-right">{{ number_format($state->total_souls) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3 py-4 text-sm text-gray-500 text-center">No data available</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Performers -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 md:p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Performers (Light Bearers)</h3>
                    <div class="overflow-x-auto -mx-4 md:mx-0">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-3 md:px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rank</th>
                                    <th class="px-3 md:px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-3 md:px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <span class="hidden sm:inline">Total Outreaches</span>
                                        <span class="sm:hidden">Outreach</span>
                                    </th>
                                    <th class="px-3 md:px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Souls</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($topPerformers as $index => $performer)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 md:px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                @if($index < 3)
                                                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-full {{ $index === 0 ? 'bg-yellow-100 text-yellow-800' : ($index === 1 ? 'bg-gray-100 text-gray-800' : 'bg-orange-100 text-orange-800') }} font-bold text-xs">
                                                        {{ $index + 1 }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-500 font-medium text-sm">{{ $index + 1 }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 md:px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="h-8 w-8 md:h-10 md:w-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center font-semibold mr-2 md:mr-3 text-xs md:text-sm flex-shrink-0">
                                                    {{ strtoupper(substr($performer->name, 0, 1)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-xs md:text-sm font-medium text-gray-900 truncate">{{ $performer->name }}</div>
                                                    <div class="text-xs text-gray-500 truncate hidden sm:block">{{ $performer->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 md:px-6 py-4 whitespace-nowrap text-xs md:text-sm text-gray-900">
                                            {{ number_format($performer->total_outreaches) }}
                                        </td>
                                        <td class="px-3 md:px-6 py-4 whitespace-nowrap text-xs md:text-sm font-bold text-brand-primary">
                                            {{ number_format($performer->outreach_sessions_sum_souls_saved ?? 0) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // Monthly Trends Chart
        const monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($monthlyData->pluck('month')) !!},
                datasets: [
                    {
                        label: 'Souls Saved',
                        data: {!! json_encode($monthlyData->pluck('total_souls')) !!},
                        borderColor: '#006400',
                        backgroundColor: 'rgba(0, 100, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Outreach Count',
                        data: {!! json_encode($monthlyData->pluck('outreach_count')) !!},
                        borderColor: '#D4AF37',
                        backgroundColor: 'rgba(212, 175, 55, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Initiative Performance Chart
        const initiativeCtx = document.getElementById('initiativeChart').getContext('2d');
        new Chart(initiativeCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($initiativePerformance->pluck('name')) !!},
                datasets: [{
                    label: 'Souls Saved',
                    data: {!! json_encode($initiativePerformance->pluck('total_souls')) !!},
                    backgroundColor: '#006400',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Geographic Distribution Chart
        const geoCtx = document.getElementById('geoChart').getContext('2d');
        new Chart(geoCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($geoDistribution->pluck('state_name')) !!},
                datasets: [{
                    data: {!! json_encode($geoDistribution->pluck('total_souls')) !!},
                    backgroundColor: [
                        '#006400',
                        '#1a4d2e',
                        '#90EE90',
                        '#D4AF37',
                        '#2C3E50',
                        '#6B7280'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });

        // Day of Week Performance Chart
        const dayCtx = document.getElementById('dayOfWeekChart').getContext('2d');
        const dayOrder = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const dayData = {!! json_encode($dayOfWeekData) !!};
        
        // Sort data by day of week order
        const sortedDayData = dayOrder.map(day => {
            const found = dayData.find(d => d.day_name === day);
            return found ? found.total_souls : 0;
        });

        new Chart(dayCtx, {
            type: 'bar',
            data: {
                labels: dayOrder,
                datasets: [{
                    label: 'Souls Saved',
                    data: sortedDayData,
                    backgroundColor: [
                        '#D4AF37', '#D4AF37', '#006400', '#006400', 
                        '#006400', '#D4AF37', '#1a4d2e'
                    ],
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const dayName = context.label;
                                const found = dayData.find(d => d.day_name === dayName);
                                const sessions = found ? found.session_count : 0;
                                return [
                                    `Souls Saved: ${context.formattedValue}`,
                                    `Sessions: ${sessions}`
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
    @endpush
</x-app-layout>
