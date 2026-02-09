<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Super Admin Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Top KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Total Souls -->
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Total Souls Saved</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['total_souls']) }}</div>
                    <div class="mt-1 text-xs text-brand-secondary flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        Global Impact
                    </div>
                </div>

                <!-- Total Outreaches -->
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Total Outreaches</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['total_outreaches']) }}</div>
                </div>

                <!-- Active Light Bearers -->
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Active Light Bearers</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['active_light_bearers']) }}</div>
                </div>

                <!-- Active Initiatives -->
                <div class="relative overflow-hidden rounded-lg bg-brand-dark-green p-6 shadow-md border border-brand-primary/20">
                    <div class="text-sm font-medium text-brand-off-white">Active Initiatives</div>
                    <div class="mt-2 text-3xl font-bold text-white">{{ number_format($stats['active_initiatives']) }}</div>
                </div>
            </div>

            <!-- Initiative Performance -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Initiative Performance</h3>
                        <a href="{{ route('initiatives.create') }}" class="inline-flex items-center px-4 py-2 bg-brand-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-dark-green transition">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Create Initiative
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Initiative Name</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Outreaches</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Souls Saved</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($initiatives as $initiative)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $initiative->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($initiative->total_outreaches) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold">{{ number_format($initiative->total_souls) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $initiative->status === 'active' ? 'bg-brand-secondary/20 text-brand-primary' : 'bg-red-100 text-red-800' }}">
                                                {{ ucfirst($initiative->status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="{{ route('initiatives.edit', $initiative) }}" class="text-brand-primary hover:text-brand-dark-green">Manage</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Registrations / System Health -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Recent User Registrations</h3>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.state-diagnostics.index') }}" class="inline-flex items-center px-3 py-1.5 border border-orange-300 text-orange-700 bg-orange-50 font-semibold text-xs uppercase tracking-widest rounded-md hover:bg-orange-100 transition">
                                State Diagnostics
                            </a>
                            <a href="{{ route('users.create') }}" class="inline-flex items-center px-3 py-1.5 border-2 border-gold text-gold bg-transparent font-semibold text-xs uppercase tracking-widest rounded-md hover:bg-gold hover:text-white transition">
                                <svg class="w-3 h-3 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                Add User
                            </a>
                            <a href="{{ route('users.index') }}" class="text-sm text-primary-600 hover:underline flex items-center">
                                View All Users
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">State</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($recent_users as $user)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $user->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->role->label ?? 'None' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->state_id ?? '-' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->created_at->format('M d, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
