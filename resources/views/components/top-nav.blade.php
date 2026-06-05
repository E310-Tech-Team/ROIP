<nav class="bg-white/80 backdrop-blur-md border-b border-gray-200/50 fixed top-0 right-0 left-0 lg:left-64 z-30 transition-all duration-300">
    <div class="px-6 sm:px-8">
        <div class="flex justify-between h-16">
            <!-- Left Side Search (Mockup Style) -->
            <div class="flex items-center flex-1">
                <div class="hidden md:flex items-center bg-gray-50 border border-gray-200/80 rounded-full px-4 py-1.5 w-80">
                    <svg class="w-4 h-4 text-gray-400 mr-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <span class="text-xs text-gray-400 flex-1 select-none">Search task</span>
                    <kbd class="text-[9px] font-semibold font-mono bg-white border border-gray-200 text-gray-400 rounded-md px-1.5 py-0.5 shadow-sm">⌘ F</kbd>
                </div>
            </div>

            <!-- Right Side Icons & Profile -->
            <div class="flex items-center space-x-4">
                <!-- Messages/Email Icon -->
                <button class="p-2 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-50 transition border border-transparent hover:border-gray-100 shadow-sm bg-white md:bg-transparent">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </button>

                <!-- Notifications -->
                <a href="{{ route('notifications.index') }}" class="relative p-2 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-50 transition border border-transparent hover:border-gray-100 shadow-sm bg-white md:bg-transparent">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    @if(Auth::user()->unreadNotifications->count() > 0)
                        <span class="absolute top-1.5 right-1.5 flex h-2 w-2 items-center justify-center rounded-full bg-red-500">
                        </span>
                    @endif
                </a>

                <!-- User Dropdown (Wrapper for Mockup User Pill) -->
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button class="flex items-center space-x-3 text-left p-1 rounded-full hover:bg-gray-50 transition focus:outline-none">
                            <!-- User Details -->
                            <div class="hidden sm:block text-right">
                                <div class="text-xs font-semibold text-gray-900 leading-tight truncate max-w-[120px]">{{ Auth::user()->name }}</div>
                                <div class="text-[9px] text-gray-400 leading-none truncate max-w-[120px] mt-0.5">{{ Auth::user()->email }}</div>
                            </div>
                            <!-- Avatar Ring -->
                            <div class="w-9 h-9 rounded-full bg-[#006400]/10 text-[#006400] flex items-center justify-center font-bold text-xs border border-[#006400]/10 shadow-sm">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-3 border-b border-gray-100">
                            <p class="text-xs text-gray-500">Signed in as</p>
                            <p class="text-xs font-medium text-gray-950 truncate mt-0.5">{{ Auth::user()->email }}</p>
                            <p class="text-[10px] text-emerald-700 bg-emerald-50 inline-block px-2 py-0.5 rounded-full font-semibold mt-1">
                                {{ Auth::user()->role->label ?? 'User' }}
                            </p>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            <svg class="w-4 h-4 mr-2.5 inline-block text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            {{ __('Profile Settings') }}
                        </x-dropdown-link>

                        @if(Auth::user()->hasActualRole(\App\Models\Role::SUPER_ADMIN))
                            <div class="border-t border-gray-100"></div>
                            <div class="px-4 py-3 bg-gray-50/50">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Admin View Switcher</p>
                                <form method="POST" action="{{ route('impersonation.start') }}" class="space-y-2">
                                    @csrf
                                    <select name="role" class="block w-full rounded-lg border-gray-200 text-xs shadow-sm focus:border-brand-primary focus:ring-brand-primary bg-white">
                                        <option value="{{ \App\Models\Role::LIGHT_BEARER }}" @selected(session('view_as_role') === \App\Models\Role::LIGHT_BEARER)>Light Bearer</option>
                                        <option value="{{ \App\Models\Role::STATE_COORDINATOR }}" @selected(session('view_as_role') === \App\Models\Role::STATE_COORDINATOR)>State Coordinator</option>
                                        <option value="{{ \App\Models\Role::INITIATIVE_ADMIN }}" @selected(session('view_as_role') === \App\Models\Role::INITIATIVE_ADMIN)>Initiative Admin</option>
                                        <option value="{{ \App\Models\Role::PARTNER_ADMIN }}" @selected(session('view_as_role') === \App\Models\Role::PARTNER_ADMIN)>Partner Admin</option>
                                    </select>
                                    <button type="submit" class="w-full inline-flex justify-center rounded-lg bg-[#006400] hover:bg-[#1a4d2e] py-1.5 text-xs font-semibold text-white transition shadow-sm">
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
                                    onclick="event.preventDefault(); this.closest('form').submit();"
                                    class="text-red-600 hover:text-red-700 hover:bg-red-50">
                                <svg class="w-4 h-4 mr-2.5 inline-block text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
