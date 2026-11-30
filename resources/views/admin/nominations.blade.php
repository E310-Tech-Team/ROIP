<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Regional Team Nominations</h2>
            <a href="{{ route('admin.nominations.export') }}" class="inline-flex items-center px-4 py-2 bg-brand-primary rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-brand-dark-green">
                Export CSV
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Regions</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $totalRegions }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5 border border-green-100">
                    <p class="text-sm text-gray-500">Submitted</p>
                    <p class="text-2xl font-semibold text-green-700">{{ $nominations->count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5 border border-red-100">
                    <p class="text-sm text-gray-500">Not yet submitted</p>
                    <p class="text-2xl font-semibold text-red-700">{{ $pendingRegions->count() }}</p>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                <h3 class="font-semibold text-gray-900">Not yet submitted ({{ $pendingRegions->count() }})</h3>
                @if ($pendingRegions->isEmpty())
                    <p class="mt-2 text-sm text-gray-600">Every region has submitted.</p>
                @else
                    <p class="mt-2 text-sm text-gray-700">{{ $pendingRegions->pluck('name')->implode(', ') }}</p>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-gray-900">Region links ({{ $links->count() }})</h3>
                    <a href="{{ route('admin.nominations.links') }}" class="inline-flex items-center px-3 py-2 bg-brand-primary rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-brand-dark-green">Download links CSV</a>
                </div>
                <p class="mt-1 text-xs text-gray-500">Each region has its own link. Treat them as private; send each only to its region.</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <tbody>
                            @foreach ($links as $link)
                                <tr class="border-b last:border-0">
                                    <td class="py-2 pr-3 whitespace-nowrap text-gray-900">{{ $link['name'] }}</td>
                                    <td class="py-2 pr-3 whitespace-nowrap">
                                        @if ($link['submitted'])
                                            <span class="text-green-700 font-medium">Submitted</span>
                                        @else
                                            <span class="text-red-700 font-medium">Not yet</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3"><input type="text" readonly value="{{ $link['url'] }}" class="w-full min-w-[16rem] text-xs border-gray-200 rounded-md" onfocus="this.select()"></td>
                                    <td class="py-2"><button type="button" class="px-3 py-1 text-xs font-semibold border border-gray-300 rounded-md hover:bg-gray-50" onclick="navigator.clipboard.writeText(@js($link['url'])); this.textContent='Copied'">Copy</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @forelse ($nominations as $nomination)
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $nomination->region->name }}
                                <span class="ml-2 text-xs font-mono text-gray-500">{{ $nomination->reference }}</span>
                            </h3>
                            <p class="text-sm text-gray-600">
                                Submitted {{ $nomination->created_at->format('d M Y H:i') }} by
                                <strong>{{ $nomination->submitter_name }}</strong>
                                ({{ $nomination->submitter_phone }}@if ($nomination->submitter_email), {{ $nomination->submitter_email }}@endif)
                                @if ($nomination->submitter_role) &middot; {{ $nomination->submitter_role }} @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.nominations.destroy', $nomination) }}"
                              onsubmit="return confirm('Reset the nomination for {{ e(addslashes($nomination->region->name)) }}? This deletes the submission ({{ $nomination->reference }}) so the region can submit again. This is logged.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center px-3 py-2 bg-red-600 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-red-700">
                                Reset
                            </button>
                        </form>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-2 pr-4 font-medium">Position</th>
                                    <th class="py-2 pr-4 font-medium">Name</th>
                                    <th class="py-2 pr-4 font-medium">Phone</th>
                                    <th class="py-2 font-medium">Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($nomination->nominees as $nominee)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pr-4 text-gray-600">{{ $positions[$nominee->position] ?? $nominee->position }}</td>
                                        <td class="py-2 pr-4 text-gray-900">{{ $nominee->full_name }}</td>
                                        <td class="py-2 pr-4">{{ $nominee->phone }}</td>
                                        <td class="py-2">{{ $nominee->email }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="bg-white shadow-sm sm:rounded-lg p-5 text-sm text-gray-600">No submissions yet.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
