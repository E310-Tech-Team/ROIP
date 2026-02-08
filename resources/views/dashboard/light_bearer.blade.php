<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Top Action -->
            <div class="bg-brand-primary rounded-lg shadow-lg p-6 text-center sm:text-left sm:flex sm:justify-between sm:items-center">
                <div class="mb-4 sm:mb-0">
                    <h3 class="text-2xl font-bold text-white">Report Your Outreach Impact</h3>
                    <p class="text-brand-secondary">Log your latest outreach session now.</p>
                </div>
                <a href="{{ route('outreach.start') }}" class="inline-block px-8 py-4 bg-white text-brand-primary font-bold rounded-lg shadow hover:bg-brand-off-white transition transform hover:-translate-y-1">
                    Report Outreach
                </a>
            </div>

            <!-- My Impact KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">My Total Souls Saved</div>
                    <div class="mt-2 text-4xl font-extrabold text-white">{{ number_format($stats['my_souls']) }}</div>
                </div>

                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">My Outreaches</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['my_outreaches']) }}</div>
                </div>

                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">People Reached (Attendance)</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['my_reach']) }}</div>
                </div>
            </div>

            <!-- My Activity History -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-dark-gray">Recent Activity</h3>
                        <a href="{{ route('outreach.index') }}" class="text-sm text-primary-600 hover:underline">View Full History</a>
                    </div>
                    
                    @if(count($my_history) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Initiative</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($my_history as $session)
                                        <tr>
                                            <td class="px-3 py-4 text-sm text-gray-500">{{ $session->created_at->format('M d, Y') }}</td>
                                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $session->initiative->name }}</td>
                                            <td class="px-3 py-4 text-sm text-gray-500">{{ $session->location->name }}</td>
                                            <td class="px-3 py-4 text-sm font-bold text-primary-600">{{ $session->souls_saved }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">No outreach sessions recorded yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
