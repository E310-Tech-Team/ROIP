<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Partner Dashboard') }} ({{ Auth::user()->partner->name ?? 'Unknown Partner' }})
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Top KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Total Souls Saved</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['total_souls']) }}</div>
                </div>

                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Total Outreaches</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['total_outreaches']) }}</div>
                </div>

                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Active Members</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['active_members']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Outreaches -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-900">Recent Outreaches by Members</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($recent_outreaches as $outreach)
                                        <tr>
                                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $outreach->user->name }}</td>
                                            <td class="px-3 py-4 text-sm text-gray-500">
                                                {{ $outreach->location->name }}
                                            </td>
                                            <td class="px-3 py-4 text-sm font-bold text-gray-900">{{ $outreach->souls_saved }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Member Leaderboard -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Members</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outreaches</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($leaderboard as $lb)
                                        <tr>
                                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $lb->name }}</td>
                                            <td class="px-3 py-4 text-sm text-gray-500">{{ $lb->outreach_sessions_count }}</td>
                                            <td class="px-3 py-4 text-sm font-bold text-brand-primary">{{ $lb->souls_saved }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
