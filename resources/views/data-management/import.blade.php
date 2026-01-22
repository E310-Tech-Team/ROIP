<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl md:text-2xl text-gray-800 leading-tight">
                {{ __('Import Data') }}
            </h2>
            <a href="{{ route('data-management.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                ← Back to Data Management
            </a>
        </div>
    </x-slot>

    <div class="py-6 md:py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            
            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <!-- Instructions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">How to Import Data</h3>
                <ol class="list-decimal list-inside space-y-2 text-sm text-gray-600">
                    <li>Prepare your CSV file with the correct headers (see formats below)</li>
                    <li>Select the type of data you're importing</li>
                    <li>Upload your CSV file (max 10MB)</li>
                    <li>Review the preview and validation results</li>
                    <li>Execute the import if everything looks good</li>
                </ol>
            </div>

            <!-- Upload Form -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Upload CSV File</h3>
                
                <form method="POST" action="{{ route('data-management.import.upload') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Import Type Selection -->
                    <div>
                        <label for="import_type" class="block text-sm font-medium text-gray-700 mb-2">
                            Import Type
                        </label>
                        <select name="import_type" id="import_type" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary">
                            <option value="">Select Import Type...</option>
                            <option value="outreach_sessions">Outreach Sessions</option>
                            <option value="users">Users</option>
                            <option value="locations">Locations</option>
                        </select>
                        @error('import_type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- File Upload -->
                    <div>
                        <label for="import_file" class="block text-sm font-medium text-gray-700 mb-2">
                            CSV File
                        </label>
                        <input type="file" 
                               name="import_file" 
                               id="import_file" 
                               accept=".csv,.txt" 
                               required
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-md file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-brand-primary file:text-white
                                      hover:file:bg-brand-dark-green
                                      file:cursor-pointer">
                        <p class="mt-1 text-xs text-gray-500">CSV or TXT format, max 10MB</p>
                        @error('import_file')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end">
                        <button type="submit" 
                                class="bg-brand-primary text-white px-6 py-2 rounded-md hover:bg-brand-dark-green transition font-semibold">
                            Continue to Preview
                        </button>
                    </div>
                </form>
            </div>

            <!-- CSV Format Guide -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">CSV Format Requirements</h3>
                
                <div class="space-y-6">
                    <!-- Outreach Sessions Format -->
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">📊 Outreach Sessions CSV</h4>
                        <div class="bg-gray-50 p-3 rounded-md overflow-x-auto">
                            <code class="text-xs text-gray-700">
                                User Email,Initiative,Location,State,Souls Saved,Attendance,Rededications,Date,Notes<br>
                                john@example.com,Campus Outreach,University of Lagos,Lagos,25,100,5,2026-01-15,Great session
                            </code>
                        </div>
                        <ul class="mt-2 text-xs text-gray-600 space-y-1">
                            <li>• <strong>Required:</strong> User Email, Initiative, Souls Saved</li>
                            <li>• <strong>Optional:</strong> Location, State, Attendance, Rededications, Date, Notes</li>
                            <li>• User and Initiative must already exist in the system</li>
                        </ul>
                    </div>

                    <!-- Users Format -->
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">👤 Users CSV</h4>
                        <div class="bg-gray-50 p-3 rounded-md overflow-x-auto">
                            <code class="text-xs text-gray-700">
                                Name,Email,Phone,State,Role<br>
                                John Doe,john@example.com,08012345678,Lagos,Light Bearer
                            </code>
                        </div>
                        <ul class="mt-2 text-xs text-gray-600 space-y-1">
                            <li>• <strong>Required:</strong> Name, Email</li>
                            <li>• <strong>Optional:</strong> Phone, State, Role</li>
                            <li>• Email must be unique (duplicates will be skipped)</li>
                            <li>• Default password: "password" (users should change on first login)</li>
                        </ul>
                    </div>

                    <!-- Locations Format -->
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">📍 Locations CSV</h4>
                        <div class="bg-gray-50 p-3 rounded-md overflow-x-auto">
                            <code class="text-xs text-gray-700">
                                Name,State,Address,Type<br>
                                University of Lagos,Lagos,Akoka Yaba,Campus
                            </code>
                        </div>
                        <ul class="mt-2 text-xs text-gray-600 space-y-1">
                            <li>• <strong>Required:</strong> Name, State</li>
                            <li>• <strong>Optional:</strong> Address, Type</li>
                            <li>• State will be created if it doesn't exist</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Warning Notice -->
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            <strong>Important:</strong> Always backup your database before importing data. Large imports cannot be undone. 
                            Test with a small file first to ensure your CSV format is correct.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
