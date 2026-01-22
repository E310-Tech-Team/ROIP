<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Initiative Admin Dashboard') }}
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
                    <div class="text-sm font-medium text-brand-off-white">My Initiatives</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['my_initiatives_count']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Outreaches -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-900">Recent Outreaches</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Light Bearer</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Initiative</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($recent_outreaches as $outreach)
                                        <tr>
                                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $outreach->user->name }}</td>
                                            <td class="px-3 py-4 text-sm text-gray-500">
                                                {{ $outreach->initiative->name }}
                                            </td>
                                            <td class="px-3 py-4 text-sm font-bold text-gray-900">{{ $outreach->souls_saved }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Initiative Performance -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Initiative Performance</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sessions</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Souls</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($initiative_performance as $init)
                                        <tr>
                                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $init->name }}</td>
                                            <td class="px-3 py-4 text-sm text-gray-500">{{ $init->outreachSessions_count }}</td>
                                            <td class="px-3 py-4 text-sm font-bold text-brand-primary">{{ $init->souls_saved_sum ?? 0 }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manage Initiatives CTA -->
            <div class="flex justify-end">
                <a href="{{ route('initiatives.index') }}" class="inline-flex items-center px-4 py-2 border-2 border-gold text-gold bg-transparent font-semibold text-xs uppercase tracking-widest rounded-md hover:bg-gold hover:text-white transition">
                    Manage My Initiatives
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
