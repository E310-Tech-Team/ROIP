<nav class="bg-white border-b border-gray-200 shadow-sm fixed top-0 right-0 left-0 lg:left-64 z-30 transition-all duration-300">
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Page Title (Optional) -->
            <div class="flex items-center">
                <h1 class="text-xl font-semibold text-gray-800">
                    @yield('page-title', 'Dashboard')
                </h1>
            </div>

            <!-- Right Side Icons -->
            <div class="flex items-center space-x-4">
                <!-- Search (Future Enhancement) -->
                <button class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </button>

                <!-- Notifications -->
                <a href="{{ route('notifications.index') }}" class="relative p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    @if(Auth::user()->unreadNotifications->count() > 0)
                        <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] text-white font-bold">
                            {{ Auth::user()->unreadNotifications->count() }}
                        </span>
                    @endif
                </a>

                <!-- User Dropdown -->
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="flex items-center p-1 text-gray-700 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition">
                            <div class="w-8 h-8 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center font-semibold">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-3 border-b border-gray-100">
                            <p class="text-sm text-gray-500">Signed in as</p>
                            <p class="text-sm font-medium text-gray-900 truncate">{{ Auth::user()->email }}</p>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            <svg class="w-4 h-4 mr-2 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        @if(Auth::user()->hasActualRole(\App\Models\Role::SUPER_ADMIN))
                            <div class="border-t border-gray-100"></div>
                            <div class="px-4 py-3">
                                <p class="text-xs text-gray-500 mb-2">View My Account As</p>
                                <form method="POST" action="{{ route('impersonation.start') }}" class="space-y-2">
                                    @csrf
                                    <select name="role" class="block w-full rounded-md border-gray-300 text-sm focus:border-brand-primary focus:ring-brand-primary">
                                        <option value="{{ \App\Models\Role::LIGHT_BEARER }}" @selected(session('view_as_role') === \App\Models\Role::LIGHT_BEARER)>Light Bearer</option>
                                        <option value="{{ \App\Models\Role::STATE_COORDINATOR }}" @selected(session('view_as_role') === \App\Models\Role::STATE_COORDINATOR)>State Coordinator</option>
                                        <option value="{{ \App\Models\Role::INITIATIVE_ADMIN }}" @selected(session('view_as_role') === \App\Models\Role::INITIATIVE_ADMIN)>Initiative Admin</option>
                                        <option value="{{ \App\Models\Role::PARTNER_ADMIN }}" @selected(session('view_as_role') === \App\Models\Role::PARTNER_ADMIN)>Partner Admin</option>
                                    </select>
                                    <button type="submit" class="w-full inline-flex justify-center rounded-md bg-brand-primary px-3 py-2 text-xs font-semibold text-white hover:bg-brand-dark-green transition">
                                        Apply View
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="border-t border-gray-100"></div>

                        <!-- Logout -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                <svg class="w-4 h-4 mr-2 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
    </div>
</nav>
