<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Outreach Details') }}
            </h2>
            <div class="flex items-center gap-4">
                @can('delete', $outreach)
                    <form method="POST" action="{{ route('outreach.destroy', $outreach) }}" onsubmit="return confirm('Delete this outreach report? This can be restored only from the database.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">
                            Delete Report
                        </button>
                    </form>
                @endcan
                <a href="{{ route('outreach.index') }}" class="text-sm text-brand-primary hover:text-brand-dark-green underline">
                    &larr; Back to History
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <!-- Header Section -->
                    <div class="border-b border-gray-200 pb-4 mb-6">
                        <h3 class="text-2xl font-bold text-brand-primary">{{ $outreach->initiative->name }}</h3>
                        <p class="text-sm text-gray-500 mt-1">Submitted on {{ $outreach->created_at->format('F d, Y \a\t h:i A') }}</p>
                    </div>

                    <!-- Submitted By -->
                    <div class="mb-6">
                        <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-2">Light Bearer</h4>
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center font-semibold mr-3">
                                {{ strtoupper(substr($outreach->user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">{{ $outreach->user->name }}</p>
                                <p class="text-sm text-gray-500">{{ $outreach->user->email }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Core Statistics -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <div class="text-sm text-green-700 font-medium">Attendance</div>
                            <div class="text-3xl font-bold text-green-900 mt-1">{{ number_format($outreach->attendance) }}</div>
                        </div>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="text-sm text-blue-700 font-medium">Souls Saved</div>
                            <div class="text-3xl font-bold text-blue-900 mt-1">{{ number_format($outreach->souls_saved) }}</div>
                        </div>
                        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                            <div class="text-sm text-purple-700 font-medium">Rededications</div>
                            <div class="text-3xl font-bold text-purple-900 mt-1">{{ number_format($outreach->rededications) }}</div>
                        </div>
                    </div>

                    <!-- Location Details -->
                    <div class="mb-6">
                        <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-2">Location</h4>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <p class="font-medium text-gray-900">{{ $outreach->location->name }}</p>
                            @if($outreach->location->address)
                                <p class="text-sm text-gray-600 mt-1">{{ $outreach->location->address }}</p>
                            @endif
                            <p class="text-xs text-gray-500 mt-1">Reported State: {{ $outreach->reportState->name ?? $outreach->location->state->name ?? 'N/A' }}</p>
                            <p class="text-xs text-gray-500 mt-1">Type: {{ ucfirst($outreach->location->type ?? 'N/A') }}</p>
                        </div>
                    </div>

                    <!-- Custom Fields -->
                    @if($outreach->session_data && count($outreach->session_data) > 0)
                        <div class="mb-6">
                            <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-3">Additional Information</h4>
                            <div class="space-y-3">
                                @foreach($outreach->session_data as $field => $value)
                                    <div class="bg-gray-50 rounded-lg p-4">
                                        <div class="text-sm font-medium text-gray-700">{{ $field }}</div>
                                        <div class="text-gray-900 mt-1">
                                            @if(is_string($value) && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')))
                                                <a href="{{ $value }}" target="_blank" class="text-brand-primary hover:text-brand-dark-green underline">
                                                    View File/Link &rarr;
                                                </a>
                                            @else
                                                {{ is_array($value) ? json_encode($value) : $value }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Notes/Testimony -->
                    @if($outreach->notes)
                        <div class="mb-6">
                            <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-2">Notes & Testimony</h4>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <p class="text-gray-900 whitespace-pre-wrap">{{ $outreach->notes }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- Metadata -->
                    <div class="border-t border-gray-200 pt-4 mt-6">
                        <div class="grid grid-cols-2 gap-4 text-xs text-gray-500">
                            <div>
                                <span class="font-medium">Created:</span> {{ $outreach->created_at->format('M d, Y h:i A') }}
                            </div>
                            <div>
                                <span class="font-medium">Last Updated:</span> {{ $outreach->updated_at->format('M d, Y h:i A') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
