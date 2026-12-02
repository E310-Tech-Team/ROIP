<x-app-layout>
    <!-- Dashboard Container -->
    <div class="px-6 py-6 max-w-[1600px] mx-auto space-y-8">
        
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
            <div>
                <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Dashboard</h1>
                <p class="text-sm text-gray-500 mt-1">Plan, prioritize, and accomplish your outreach goals with ease.</p>
            </div>
            
            <div class="flex items-center space-x-3">
                <a href="{{ route('initiatives.create') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-[#006400] hover:bg-[#1a4d2e] text-white text-xs font-bold rounded-full transition shadow-md shadow-emerald-950/10">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Add Project
                </a>
                <a href="{{ route('data-management.import') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-white border border-gray-200 text-[#006400] hover:bg-gray-50 text-xs font-bold rounded-full transition shadow-sm">
                    Import Data
                </a>
            </div>
        </div>

        <!-- KPI Cards Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Projects (Souls Saved) -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#006400] to-[#0e3a17] p-6 text-white shadow-xl shadow-emerald-950/10">
                <div class="flex justify-between items-start">
                    <span class="text-xs font-semibold text-emerald-100 uppercase tracking-wider">Total Souls Saved</span>
                    <a href="{{ route('reports.index') }}" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </a>
                </div>
                <div class="mt-4">
                    <div class="text-4xl font-extrabold tracking-tight">{{ number_format($stats['total_souls']) }}</div>
                    <div class="mt-2 text-[10px] text-emerald-200 flex items-center">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12 7a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0V8.414l-4.293 4.293a1 1 0 01-1.414 0L8 10.414l-4.293 4.293a1 1 0 01-1.414-1.414l5-5a1 1 0 011.414 0L9 10.586 12.586 7z" clip-rule="evenodd"></path>
                        </svg>
                        Global impact recorded
                    </div>
                </div>
            </div>

            <!-- Ended Projects (Outreaches) -->
            <div class="relative overflow-hidden rounded-3xl bg-white border border-gray-100 p-6 shadow-sm">
                <div class="flex justify-between items-start">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Ended Projects</span>
                    <div class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-4xl font-extrabold text-gray-900 tracking-tight">{{ number_format($stats['total_outreaches']) }}</div>
                    <div class="mt-2 text-[10px] text-emerald-600 flex items-center font-medium">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12 7a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0V8.414l-4.293 4.293a1 1 0 01-1.414 0L8 10.414l-4.293 4.293a1 1 0 01-1.414-1.414l5-5a1 1 0 011.414 0L9 10.586 12.586 7z" clip-rule="evenodd"></path>
                        </svg>
                        Increased from last month
                    </div>
                </div>
            </div>

            <!-- Running Projects (Active Light Bearers) -->
            <div class="relative overflow-hidden rounded-3xl bg-white border border-gray-100 p-6 shadow-sm">
                <div class="flex justify-between items-start">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Running Projects</span>
                    <div class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-4xl font-extrabold text-gray-900 tracking-tight">{{ number_format($stats['active_light_bearers']) }}</div>
                    <div class="mt-2 text-[10px] text-emerald-600 flex items-center font-medium">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12 7a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0V8.414l-4.293 4.293a1 1 0 01-1.414 0L8 10.414l-4.293 4.293a1 1 0 01-1.414-1.414l5-5a1 1 0 011.414 0L9 10.586 12.586 7z" clip-rule="evenodd"></path>
                        </svg>
                        Active mobilized winners
                    </div>
                </div>
            </div>

            <!-- Pending Project (Active Initiatives) -->
            <div class="relative overflow-hidden rounded-3xl bg-white border border-gray-100 p-6 shadow-sm">
                <div class="flex justify-between items-start">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Pending Project</span>
                    <div class="w-8 h-8 rounded-full bg-gray-50 flex items-center justify-center text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-4xl font-extrabold text-gray-900 tracking-tight">{{ number_format($stats['active_initiatives']) }}</div>
                    <div class="mt-2 text-[10px] text-amber-600 flex items-center font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span>
                        On Discussion
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Dashboard Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left 2 Columns -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Project Analytics (Bar Chart Mockup Style) -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Project Analytics</h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">Weekly overview of outreach saved souls.</p>
                        </div>
                        <div class="flex space-x-2">
                            <span class="px-3 py-1 text-[10px] font-semibold rounded-full bg-gray-50 text-gray-500">Weekly</span>
                        </div>
                    </div>
                    
                    <!-- SVG & CSS Bar Chart -->
                    <div class="relative h-48 flex items-end justify-between px-2 pt-6">
                        <!-- Chart Grid Lines -->
                        <div class="absolute inset-x-0 top-6 border-b border-gray-50"></div>
                        <div class="absolute inset-x-0 top-18 border-b border-gray-50"></div>
                        <div class="absolute inset-x-0 top-30 border-b border-gray-50"></div>
                        <div class="absolute inset-x-0 top-42 border-b border-gray-50"></div>

                        <!-- Sunday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 group-hover:bg-[#006400]/20 rounded-full h-24 transition duration-300 flex items-end">
                                <div class="w-full bg-gradient-to-t from-[#83c5be] to-[#90ee90] rounded-full h-1/3 group-hover:from-[#006400] group-hover:to-[#90ee90] transition duration-300"></div>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-2 font-medium">S</span>
                        </div>

                        <!-- Monday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 rounded-full h-32 flex items-end">
                                <div class="w-full bg-[#006400] rounded-full h-full"></div>
                            </div>
                            <span class="text-[10px] text-gray-900 font-bold mt-2">M</span>
                        </div>

                        <!-- Tuesday Bar (Active with tooltip) -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <!-- Tooltip -->
                            <div class="absolute -top-6 bg-emerald-50 border border-emerald-100 text-[#006400] font-bold text-[9px] px-1.5 py-0.5 rounded shadow-sm z-10 transition duration-300">
                                74%
                            </div>
                            <div class="w-8 bg-gray-100 rounded-full h-32 flex items-end">
                                <div class="w-full bg-[#90ee90]/80 rounded-full h-3/4"></div>
                            </div>
                            <span class="text-[10px] text-gray-900 font-bold mt-2">T</span>
                        </div>

                        <!-- Wednesday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 rounded-full h-36 flex items-end">
                                <div class="w-full bg-[#082210] rounded-full h-full"></div>
                            </div>
                            <span class="text-[10px] text-gray-900 font-bold mt-2">W</span>
                        </div>

                        <!-- Thursday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 rounded-full h-32 flex items-end">
                                <div class="w-full bg-gradient-to-t from-gray-200 to-gray-300 rounded-full h-2/3 group-hover:from-[#006400] group-hover:to-[#90ee90] transition duration-300"></div>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-2 font-medium">T</span>
                        </div>

                        <!-- Friday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 rounded-full h-32 flex items-end">
                                <div class="w-full bg-gradient-to-t from-gray-200 to-gray-300 rounded-full h-1/2 group-hover:from-[#006400] group-hover:to-[#90ee90] transition duration-300"></div>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-2 font-medium">F</span>
                        </div>

                        <!-- Saturday Bar -->
                        <div class="flex flex-col items-center flex-1 group relative">
                            <div class="w-8 bg-gray-100 rounded-full h-28 flex items-end">
                                <div class="w-full bg-gradient-to-t from-gray-200 to-gray-300 rounded-full h-2/5 group-hover:from-[#006400] group-hover:to-[#90ee90] transition duration-300"></div>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-2 font-medium">S</span>
                        </div>
                    </div>
                </div>

                <!-- Team Collaboration -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Team Collaboration</h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">Active team members and coordinator actions.</p>
                        </div>
                        <a href="{{ route('users.create') }}" class="inline-flex items-center px-3.5 py-1.5 border border-gray-200 hover:bg-gray-50 text-gray-600 text-[10px] font-bold rounded-full transition shadow-sm">
                            + Add Member
                        </a>
                    </div>
                    
                    <div class="divide-y divide-gray-100">
                        @foreach($recent_users as $index => $user)
                            <div class="flex items-center justify-between py-3.5 first:pt-0 last:pb-0">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <!-- Dynamic Avatar -->
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#006400]/10 to-[#90ee90]/20 text-[#006400] flex items-center justify-center font-bold text-xs shadow-inner flex-shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-semibold text-gray-900 truncate">{{ $user->name }}</h4>
                                        <p class="text-[10px] text-gray-400 truncate mt-0.5">
                                            @if($user->role)
                                                Active as {{ $user->role->label }}
                                            @else
                                                New Registered Account
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <!-- Status Pill mapping mockup -->
                                    @php
                                        $statuses = [
                                            ['label' => 'Completed', 'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-100'],
                                            ['label' => 'In Progress', 'class' => 'bg-amber-50 text-amber-700 border border-amber-100'],
                                            ['label' => 'Pending', 'class' => 'bg-rose-50 text-rose-700 border border-rose-100']
                                        ];
                                        $status = $statuses[$index % 3];
                                    @endphp
                                    <span class="px-2.5 py-1 text-[9px] font-bold rounded-full {{ $status['class'] }}">
                                        {{ $status['label'] }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-8">
                <!-- Reminders Card -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Reminders</span>
                    <h3 class="text-lg font-extrabold text-gray-900 mt-3 leading-snug">State Coordinator Diagnostics</h3>
                    <p class="text-xs text-gray-400 mt-1">Scheduled checks: 02.00 pm - 04.00 pm</p>
                    
                    <a href="{{ route('admin.state-diagnostics.index') }}" class="w-full mt-5 inline-flex items-center justify-center px-4 py-2.5 bg-[#006400] hover:bg-[#1a4d2e] text-white text-xs font-bold rounded-xl transition shadow-md shadow-emerald-950/10">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 00-2 2z"></path>
                        </svg>
                        Start Diagnostics
                    </a>
                </div>

                <!-- Regional Team Nominations -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Reach4Christ</span>
                    <h3 class="text-lg font-extrabold text-gray-900 mt-3 leading-snug">Regional Team Nominations</h3>
                    <p class="text-xs text-gray-400 mt-1">Submissions, regions still pending, CSV export</p>
                    <a href="{{ route('admin.nominations.index') }}" class="w-full mt-5 inline-flex items-center justify-center px-4 py-2.5 bg-[#006400] hover:bg-[#1a4d2e] text-white text-xs font-bold rounded-xl transition shadow-md shadow-emerald-950/10">
                        View Nominations
                    </a>
                </div>

                <!-- Project Progress Gauge -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm flex flex-col items-center">
                    <div class="w-full text-left">
                        <h3 class="text-sm font-bold text-gray-900">Project Progress</h3>
                    </div>
                    
                    <!-- SVG Arc Gauge -->
                    <div class="relative w-40 h-24 mt-6">
                        <svg class="w-full h-full" viewBox="0 0 100 50">
                            <!-- Background Arc -->
                            <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="#e2e8f0" stroke-width="8" stroke-linecap="round"/>
                            <!-- Active Progress Arc (41%) -->
                            <path d="M 10 50 A 40 40 0 0 1 54.4 22.3" fill="none" stroke="#006400" stroke-width="8" stroke-linecap="round"/>
                        </svg>
                        <div class="absolute inset-x-0 bottom-2 text-center flex flex-col items-center">
                            <span class="text-2xl font-extrabold text-gray-900 tracking-tight">41%</span>
                            <span class="text-[9px] text-gray-400 font-bold uppercase mt-0.5">Project Ended</span>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="flex items-center space-x-3 mt-4 w-full justify-center text-[9px] font-bold text-gray-400">
                        <div class="flex items-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#006400] mr-1"></span>
                            Completed
                        </div>
                        <div class="flex items-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#90ee90] mr-1"></span>
                            In Progress
                        </div>
                        <div class="flex items-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-200 mr-1"></span>
                            Pending
                        </div>
                    </div>
                </div>

                <!-- Project List (Active Initiatives) -->
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-bold text-gray-900">Initiatives</h3>
                        <a href="{{ route('initiatives.create') }}" class="px-2.5 py-1 text-[9px] font-bold rounded-full bg-gray-50 border border-gray-100 text-gray-600 hover:bg-gray-100 transition">+ New</a>
                    </div>
                    
                    <div class="space-y-3">
                        @foreach($initiatives->take(4) as $init)
                            <div class="flex items-center justify-between p-3 border border-gray-50 rounded-2xl hover:bg-gray-50/50 transition">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-[#006400]/5 flex items-center justify-center text-[#006400] flex-shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-semibold text-gray-900 truncate">{{ $init->name }}</h4>
                                        <p class="text-[9px] text-gray-400 mt-0.5">Active Initiative</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 text-[8px] font-bold uppercase rounded-full {{ $init->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $init->status }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Time Tracker Card -->
                <div 
                    x-data="{ 
                        running: false, 
                        time: 5048, 
                        timer: null,
                        formatTime(seconds) {
                            let h = Math.floor(seconds / 3600).toString().padStart(2, '0');
                            let m = Math.floor((seconds % 3600) / 60).toString().padStart(2, '0');
                            let s = (seconds % 60).toString().padStart(2, '0');
                            return `${h}:${m}:${s}`;
                        },
                        toggle() {
                            if (this.running) {
                                clearInterval(this.timer);
                                this.running = false;
                            } else {
                                this.running = true;
                                this.timer = setInterval(() => { this.time++; }, 1000);
                            }
                        },
                        stop() {
                            clearInterval(this.timer);
                            this.running = false;
                            // Reset time
                            this.time = 0;
                            // Redirect to reporting screen
                            window.location.href = '{{ route('outreach.start') }}';
                        }
                    }"
                    class="time-tracker-bg rounded-3xl p-6 text-white shadow-xl shadow-emerald-950/20"
                >
                    <div class="time-tracker-waves"></div>
                    
                    <span class="text-xs font-bold text-emerald-200 uppercase tracking-widest relative z-10">Time Tracker</span>
                    
                    <div class="my-6 text-center relative z-10">
                        <div class="text-4xl font-extrabold tracking-widest font-mono text-white filter drop-shadow" x-text="formatTime(time)">
                            01:24:08
                        </div>
                    </div>
                    
                    <div class="flex justify-center space-x-3 relative z-10">
                        <!-- Play/Pause Button -->
                        <button @click="toggle()" class="w-10 h-10 rounded-full bg-white hover:bg-gray-100 flex items-center justify-center text-[#0f3d1f] shadow-md transition transform active:scale-95">
                            <!-- Play Icon -->
                            <svg x-show="!running" class="w-4 h-4 fill-current ml-0.5" viewBox="0 0 24 24">
                                <path d="M8 5v14l11-7z"></path>
                            </svg>
                            <!-- Pause Icon -->
                            <svg x-show="running" class="w-4 h-4 fill-current" viewBox="0 0 24 24" style="display: none;">
                                <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"></path>
                            </svg>
                        </button>
                        
                        <!-- Stop Button -->
                        <button @click="stop()" class="w-10 h-10 rounded-full bg-red-600 hover:bg-red-700 flex items-center justify-center text-white shadow-md transition transform active:scale-95">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                <path d="M6 6h12v12H6z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
