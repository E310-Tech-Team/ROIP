<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl md:text-2xl text-gray-800 leading-tight">
                {{ __('Import Preview') }}
            </h2>
            <a href="{{ route('data-management.import') }}" class="text-sm text-gray-600 hover:text-gray-900">
                ← Back to Upload
            </a>
        </div>
    </x-slot>

    <div class="py-6 md:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            
            <!-- Summary Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-blue-100 rounded-md p-3">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-5">
                            <p class="text-sm font-medium text-gray-500">Total Rows</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ count($data) }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 {{ count($validation['errors']) > 0 ? 'bg-red-100' : 'bg-green-100' }} rounded-md p-3">
                            <svg class="h-6 w-6 {{ count($validation['errors']) > 0 ? 'text-red-600' : 'text-green-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <div class="ml-5">
                            <p class="text-sm font-medium text-gray-500">Errors</p>
                            <p class="text-2xl font-semibold {{ count($validation['errors']) > 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ count($validation['errors']) }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-yellow-100 rounded-md p-3">
                            <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <div class="ml-5">
                            <p class="text-sm font-medium text-gray-500">Warnings</p>
                            <p class="text-2xl font-semibold text-yellow-600">{{ count($validation['warnings']) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Validation Results -->
            @if(count($validation['errors']) > 0)
                <div class="bg-red-50 border-l-4 border-red-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div class="ml-3 flex-1">
                            <h3 class="text-sm font-medium text-red-800">Validation Errors ({{ count($validation['errors']) }})</h3>
                            <div class="mt-2 text-sm text-red-700">
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach(array_slice($validation['errors'], 0, 10) as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                    @if(count($validation['errors']) > 10)
                                        <li class="text-red-600 font-semibold">... and {{ count($validation['errors']) - 10 }} more errors</li>
                                    @endif
                                </ul>
                            </div>
                            <p class="mt-3 text-sm text-red-800 font-semibold">
                                ⚠️ Please fix these errors in your CSV file before importing.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            @if(count($validation['warnings']) > 0)
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9 .92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div class="ml-3 flex-1">
                            <h3 class="text-sm font-medium text-yellow-800">Warnings ({{ count($validation['warnings']) }})</h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach(array_slice($validation['warnings'], 0, 5) as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                    @if(count($validation['warnings']) > 5)
                                        <li class="text-yellow-600 font-semibold">... and {{ count($validation['warnings']) - 5 }} more warnings</li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(count($validation['errors']) === 0 && count($validation['warnings']) === 0)
                <div class="bg-green-50 border-l-4 border-green-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700 font-semibold">
                                ✅ All validation checks passed! Your data is ready to import.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Data Preview -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Preview (First 20 Rows)</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                    @if(count($data) > 0)
                                        @foreach(array_keys($data[0]) as $header)
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ $header }}</th>
                                        @endforeach
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach(array_slice($data, 0, 20) as $index => $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $index + 1 }}</td>
                                        @foreach($row as $value)
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ $value }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if(count($data) > 20)
                            <p class="mt-4 text-sm text-gray-500 text-center">
                                Showing 20 of {{ count($data) }} total rows
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Ready to Import?</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            @if(count($validation['errors']) > 0)
                                Fix the errors above before proceeding.
                            @else
                                Click "Execute Import" to import {{ count($data) }} {{ Str::plural('record', count($data)) }}.
                            @endif
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('data-management.import') }}" 
                           class="bg-gray-200 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-300 transition font-semibold">
                            Cancel
                        </a>
                        @if(count($validation['errors']) === 0)
                            <form method="POST" action="{{ route('data-management.import.execute') }}">
                                @csrf
                                <button type="submit" 
                                        onclick="return confirm('Are you sure you want to import {{ count($data) }} records? This action cannot be easily undone.')"
                                        class="bg-brand-primary text-white px-6 py-2 rounded-md hover:bg-brand-dark-green transition font-semibold">
                                    Execute Import
                                </button>
                            </form>
                        @else
                            <button type="button" 
                                    disabled
                                    class="bg-gray-300 text-gray-500 px-6 py-2 rounded-md cursor-not-allowed font-semibold">
                                Execute Import
                            </button>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
