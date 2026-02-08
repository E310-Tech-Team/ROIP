<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Select Initiative') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($initiatives as $initiative)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 hover:shadow-lg transition-shadow duration-300 border-l-4 border-brand-primary">
                        <h3 class="text-xl font-bold text-gray-900 mb-2">{{ $initiative->name }}</h3>
                        <p class="text-gray-600 mb-4">{{ Str::limit($initiative->description, 100) }}</p>
                        <a href="{{ route('outreach.create', $initiative) }}" class="inline-block w-full text-center px-4 py-2 bg-brand-primary text-white font-semibold rounded hover:bg-brand-dark-green transition-colors">
                            Report Outreach
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
