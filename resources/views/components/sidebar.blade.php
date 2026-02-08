<!-- Sidebar for Desktop -->
<aside 
    x-data="{ open: true }" 
    :class="open ? 'w-64' : 'w-20'" 
    class="hidden lg:flex flex-col fixed inset-y-0 left-0 bg-brand-primary shadow-xl transition-all duration-300 z-40"
>
    <!-- Logo Section -->
    <div class="flex items-center justify-between px-4 py-6 border-b border-white/10">
        <div x-show="open" class="flex items-center space-x-3" x-transition>
            <img src="{{ asset('images/logo.png') }}" class="h-10 w-10" alt="Logo">
            <span class="font-bold text-white text-lg">LB Hub</span>
        </div>
        <button @click="open = !open" class="text-white hover:bg-brand-dark-green p-2 rounded-lg transition">
            <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
            <svg x-show="open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 px-3 py-4 overflow-y-auto">
        <!-- Dashboard -->
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span x-show="open" x-transition>Dashboard</span>
        </x-sidebar-link>

        <!-- Analytics (Super Admin, State Coordinator, Initiative Admin, Partner Admin) -->
        @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN) || Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR) || Auth::user()->hasRole(\App\Models\Role::INITIATIVE_ADMIN) || Auth::user()->hasRole(\App\Models\Role::PARTNER_ADMIN))
            <x-sidebar-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                <span x-show="open" x-transition>Analytics</span>
            </x-sidebar-link>
        @endif

        <!-- Report Outreach -->
        <x-sidebar-link :href="route('outreach.start')" :active="request()->routeIs('outreach.start') || request()->routeIs('outreach.create')">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span x-show="open" x-transition>Report Outreach</span>
        </x-sidebar-link>

        <!-- My History -->
        <x-sidebar-link :href="route('outreach.index')" :active="request()->routeIs('outreach.index') || request()->routeIs('outreach.show')">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            <span x-show="open" x-transition>My History</span>
        </x-sidebar-link>

        <!-- Reports -->
        <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
            </svg>
            <span x-show="open" x-transition>Reports</span>
        </x-sidebar-link>

        <!-- Divider -->
        <div x-show="open" class="border-t border-white/10 my-4" x-transition></div>

        <!-- Super Admin Section -->
        @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN))
            <div x-show="open" class="px-4 py-2 text-xs font-semibold text-brand-secondary uppercase tracking-wider" x-transition>
                Administration
            </div>
            
            <x-sidebar-link :href="route('initiatives.index')" :active="request()->routeIs('initiatives.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                <span x-show="open" x-transition>Initiatives</span>
            </x-sidebar-link>

            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <span x-show="open" x-transition>Users</span>
            </x-sidebar-link>

            <x-sidebar-link :href="route('data-management.index')" :active="request()->routeIs('data-management.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
                </svg>
                <span x-show="open" x-transition>Data Management</span>
            </x-sidebar-link>
        @endif

        <!-- State Coordinator Section -->
        @if(Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR))
            <div x-show="open" class="border-t border-white/10 my-4" x-transition></div>
            <div x-show="open" class="px-4 py-2 text-xs font-semibold text-brand-secondary uppercase tracking-wider" x-transition>
                Coordination
            </div>
            
            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <span x-show="open" x-transition>Manage LBs</span>
            </x-sidebar-link>
        @endif
    </nav>

    <!-- User Section at Bottom -->
    <div class="border-t border-white/10 p-4">
        <div class="flex items-center" :class="open ? 'justify-between' : 'justify-center'">
            <div x-show="open" class="flex items-center min-w-0 flex-1" x-transition>
                <div class="w-8 h-8 rounded-full bg-brand-accent text-brand-dark-text flex items-center justify-center font-semibold text-sm flex-shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="ml-3 min-w-0 flex-1">
                    <p class="text-sm font-medium text-white truncate">{{ Auth::user()->name }}</p>
                    <p class="text-xs text-brand-secondary truncate">{{ Auth::user()->role->label ?? 'User' }}</p>
                </div>
            </div>
            <div x-show="!open" class="w-8 h-8 rounded-full bg-brand-accent text-brand-dark-text flex items-center justify-center font-semibold text-sm" x-transition>
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
        </div>
    </div>
</aside>

<!-- Mobile Sidebar -->
<div x-data="{ mobileOpen: false }" class="lg:hidden">
    <!-- Mobile Menu Button -->
    <button 
        @click="mobileOpen = !mobileOpen"
        class="fixed bottom-4 right-4 z-50 bg-brand-primary text-white p-4 rounded-full shadow-lg hover:bg-brand-dark-green transition"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
    </button>

    <!-- Mobile Sidebar Overlay -->
    <div 
        x-show="mobileOpen" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileOpen = false"
        class="fixed inset-0 bg-black bg-opacity-50 z-40"
        style="display: none;"
    ></div>

    <!-- Mobile Sidebar -->
    <aside 
        x-show="mobileOpen"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 w-64 bg-brand-primary shadow-xl z-50 flex flex-col"
        style="display: none;"
    >
        <!-- Same content as desktop sidebar but always expanded -->
        <div class="flex items-center justify-between px-4 py-6 border-b border-white/10">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('images/logo.png') }}" class="h-10 w-10" alt="Logo">
                <span class="font-bold text-white text-lg">Light Bearers Hub</span>
            </div>
            <button @click="mobileOpen = false" class="text-white hover:bg-brand-dark-green p-2 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 overflow-y-auto">
            <!-- Same navigation links as desktop -->
            <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                <span>Dashboard</span>
            </x-sidebar-link>

            @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN) || Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR) || Auth::user()->hasRole(\App\Models\Role::INITIATIVE_ADMIN) || Auth::user()->hasRole(\App\Models\Role::PARTNER_ADMIN))
                <x-sidebar-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <span>Analytics</span>
                </x-sidebar-link>
            @endif

            <x-sidebar-link :href="route('outreach.start')" :active="request()->routeIs('outreach.start') || request()->routeIs('outreach.create')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Report Outreach</span>
            </x-sidebar-link>

            <x-sidebar-link :href="route('outreach.index')" :active="request()->routeIs('outreach.index') || request()->routeIs('outreach.show')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <span>My History</span>
            </x-sidebar-link>

            <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <span>Reports</span>
            </x-sidebar-link>

            @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN))
                <div class="border-t border-white/10 my-4"></div>
                <div class="px-4 py-2 text-xs font-semibold text-brand-secondary uppercase tracking-wider">
                    Administration
                </div>
                
                <x-sidebar-link :href="route('initiatives.index')" :active="request()->routeIs('initiatives.*')">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    <span>Initiatives</span>
                </x-sidebar-link>

                <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    <span>Users</span>
                </x-sidebar-link>

                <x-sidebar-link :href="route('data-management.index')" :active="request()->routeIs('data-management.*')">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
                    </svg>
                    <span>Data Management</span>
                </x-sidebar-link>
            @endif

            @if(Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR))
                <div class="border-t border-white/10 my-4"></div>
                <div class="px-4 py-2 text-xs font-semibold text-brand-secondary uppercase tracking-wider">
                    Coordination
                </div>
                
                <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    <span>Manage LBs</span>
                </x-sidebar-link>
            @endif
        </nav>

        <!-- User Section at Bottom -->
        <div class="border-t border-white/10 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center min-w-0 flex-1">
                    <div class="w-8 h-8 rounded-full bg-brand-accent text-brand-dark-text flex items-center justify-center font-semibold text-sm flex-shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="ml-3 min-w-0 flex-1">
                        <p class="text-sm font-medium text-white truncate">{{ Auth::user()->name }}</p>
                        <p class="text-xs text-brand-secondary truncate">{{ Auth::user()->role->label ?? 'User' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</div>
