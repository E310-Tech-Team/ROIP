<!-- Sidebar for Desktop -->
<aside class="hidden lg:flex flex-col fixed inset-y-0 left-0 w-64 bg-[#f8f9fa] border-r border-gray-200/80 transition-all duration-300 z-40">
    <!-- Logo Section -->
    <div class="flex items-center px-6 py-6 border-b border-gray-100">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-3">
            <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-[#006400]/10 text-[#006400]">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 3.5 1 9a7 7 0 0 1-9 9Z"></path>
                    <path d="M9 11.5l2 2 4.5-4.5"></path>
                </svg>
            </div>
            <span class="font-bold text-gray-900 text-lg tracking-tight">Donezo</span>
        </a>
    </div>

    <!-- Navigation Links -->
    <div class="flex-1 flex flex-col justify-between overflow-y-auto pt-6">
        <nav class="px-4 space-y-6">
            <!-- Menu Group -->
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Menu
                </div>
                <div class="space-y-1">
                    <!-- Dashboard -->
                    <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                        </svg>
                        <span>Dashboard</span>
                    </x-sidebar-link>

                    <!-- Report Outreach (Tasks equivalent) -->
                    <x-sidebar-link :href="route('outreach.start')" :active="request()->routeIs('outreach.start') || request()->routeIs('outreach.create')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <span class="flex-1">Tasks</span>
                        <span class="px-2 py-0.5 text-[10px] font-bold bg-[#006400]/10 text-[#006400] rounded-full">12+</span>
                    </x-sidebar-link>

                    <!-- History / Calendar -->
                    <x-sidebar-link :href="route('outreach.index')" :active="request()->routeIs('outreach.index') || request()->routeIs('outreach.show')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Calendar</span>
                    </x-sidebar-link>

                    <!-- Analytics -->
                    @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN) || Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR) || Auth::user()->hasRole(\App\Models\Role::INITIATIVE_ADMIN) || Auth::user()->hasRole(\App\Models\Role::PARTNER_ADMIN))
                        <x-sidebar-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')">
                            <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span>Analytics</span>
                        </x-sidebar-link>
                    @endif

                    <!-- Team / Users -->
                    <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span>Team</span>
                    </x-sidebar-link>

                    @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN))
                        <!-- Data Management for Super Admin -->
                        <x-sidebar-link :href="route('data-management.index')" :active="request()->routeIs('data-management.*')">
                            <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
                            </svg>
                            <span>Data Management</span>
                        </x-sidebar-link>
                    @endif
                </div>
            </div>

            <!-- General Group -->
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    General
                </div>
                <div class="space-y-1">
                    <!-- Settings -->
                    <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Settings</span>
                    </x-sidebar-link>

                    <!-- Reports (for state coordinators & admins) -->
                    <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                        <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Help</span>
                    </x-sidebar-link>

                    <!-- Logout -->
                    <form method="POST" action="{{ route('logout') }}" id="sidebar-logout-form">
                        @csrf
                        <a href="#" onclick="event.preventDefault(); document.getElementById('sidebar-logout-form').submit();" class="group flex items-center px-4 py-3 text-sm font-medium text-gray-500 hover:text-red-600 hover:bg-red-50/50 border-l-4 border-transparent -ml-3 pl-5 transition-all duration-200">
                            <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span>Logout</span>
                        </a>
                    </form>
                </div>
            </div>
        </nav>

        <!-- Promotion Card at Bottom -->
        <div class="p-4 mt-6">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0f3d1f] to-[#082210] p-5 text-white shadow-lg shadow-emerald-950/20">
                <div class="absolute -right-8 -bottom-8 w-20 h-20 rounded-full bg-emerald-500/10 pointer-events-none"></div>
                <div class="absolute -right-4 -bottom-12 w-24 h-24 rounded-full bg-emerald-500/5 pointer-events-none"></div>
                
                <div class="relative z-10 flex flex-col space-y-3">
                    <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#90ee90]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold text-white">Download our Mobile App</h4>
                        <p class="text-[10px] text-gray-300 mt-1 leading-normal">Get easy access on the go with our web app.</p>
                    </div>
                    <button onclick="installApp()" class="w-full py-2 px-3 bg-[#006400] hover:bg-[#1a4d2e] text-white text-[10px] font-semibold rounded-lg transition text-center shadow-md shadow-black/10">
                        Download
                    </button>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Mobile Sidebar Overlay & Sidebar -->
<div x-data="{ mobileOpen: false }" class="lg:hidden">
    <!-- Mobile Menu Button -->
    <button 
        @click="mobileOpen = !mobileOpen"
        class="fixed bottom-4 right-4 z-50 bg-[#006400] text-white p-4 rounded-full shadow-lg hover:bg-[#1a4d2e] transition"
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
        class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40"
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
        class="fixed inset-y-0 left-0 w-64 bg-[#f8f9fa] shadow-2xl z-50 flex flex-col"
        style="display: none;"
    >
        <div class="flex items-center justify-between px-6 py-6 border-b border-gray-100">
            <div class="flex items-center space-x-3">
                <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-[#006400]/10 text-[#006400]">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 3.5 1 9a7 7 0 0 1-9 9Z"></path>
                        <path d="M9 11.5l2 2 4.5-4.5"></path>
                    </svg>
                </div>
                <span class="font-bold text-gray-900 text-lg tracking-tight">Donezo</span>
            </div>
            <button @click="mobileOpen = false" class="text-gray-400 hover:text-gray-600 p-2 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-6">
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    Menu
                </div>
                <div class="space-y-1">
                    <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                        </svg>
                        <span>Dashboard</span>
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('outreach.start')" :active="request()->routeIs('outreach.start') || request()->routeIs('outreach.create')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <span>Tasks</span>
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('outreach.index')" :active="request()->routeIs('outreach.index') || request()->routeIs('outreach.show')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Calendar</span>
                    </x-sidebar-link>

                    @if(Auth::user()->hasRole(\App\Models\Role::SUPER_ADMIN) || Auth::user()->hasRole(\App\Models\Role::STATE_COORDINATOR) || Auth::user()->hasRole(\App\Models\Role::INITIATIVE_ADMIN) || Auth::user()->hasRole(\App\Models\Role::PARTNER_ADMIN))
                        <x-sidebar-link :href="route('analytics.index')" :active="request()->routeIs('analytics.*')" @click="mobileOpen = false">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span>Analytics</span>
                        </x-sidebar-link>
                    @endif

                    <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span>Team</span>
                    </x-sidebar-link>
                </div>
            </div>

            <div>
                <div class="px-3 mb-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                    General
                </div>
                <div class="space-y-1">
                    <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Settings</span>
                    </x-sidebar-link>

                    <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" @click="mobileOpen = false">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Help</span>
                    </x-sidebar-link>

                    <form method="POST" action="{{ route('logout') }}" id="mobile-logout-form">
                        @csrf
                        <a href="#" onclick="event.preventDefault(); document.getElementById('mobile-logout-form').submit();" class="group flex items-center px-4 py-3 text-sm font-medium text-gray-500 hover:text-red-600 hover:bg-red-50/50 border-l-4 border-transparent -ml-3 pl-5 transition-all duration-200">
                            <svg class="w-5 h-5 mr-3 text-current transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span>Logout</span>
                        </a>
                    </form>
                </div>
            </div>
        </nav>
    </aside>
</div>
