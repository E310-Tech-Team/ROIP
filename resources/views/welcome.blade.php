<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo', [
        'seoTitle' => 'Light Bearers Hub',
        'seoDescription' => 'Reach4Christ Hub helps teams track outreach sessions, collaborate, and report gospel impact.',
        'seoCanonical' => route('home'),
        'seoNoIndex' => false,
        'seoKeywords' => 'ministry outreach tracking, church outreach software, evangelism dashboard, impact reporting',
        'seoJsonLd' => [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('app.name', 'Reach4Christ Hub'),
            'url' => route('home'),
            'description' => 'Outreach tracking and reporting platform for ministry teams.',
        ],
    ])
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.google-tag')
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-900">
    <div class="min-h-screen flex flex-col items-center justify-start sm:justify-center relative overflow-hidden px-3 py-5 sm:px-0 sm:py-0">
        
        <!-- Background Elements -->
        <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-br from-brand-primary via-brand-dark-green to-primary-900 opacity-100 z-0"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-30 z-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>

        <!-- Glass Container -->
        <div class="relative z-10 w-full max-w-xl sm:max-w-lg px-4 sm:px-6 py-6 sm:py-12 bg-white/10 backdrop-blur-md rounded-2xl shadow-2xl border border-white/20 text-center">
            
            <!-- Logo area -->
            <div class="mb-5 sm:mb-8 flex justify-center">
                <!-- Replace with actual logo if available, utilizing a placeholder icon for now -->
                <div class="h-20 w-20 sm:h-24 sm:w-24 bg-white rounded-full flex items-center justify-center shadow-lg transform hover:scale-105 transition duration-300 border-4 border-brand-accent p-2">
                    <img src="{{ asset('images/logo.png') }}" alt="Reach4Christ Logo" class="h-full w-full object-contain">
                </div>
            </div>

            <!-- Hero Text -->
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight mb-2 drop-shadow-md">
                Reach4Christ <span class="text-brand-accent">Hub</span>
            </h1>
            <p class="text-base sm:text-lg text-brand-secondary mb-6 sm:mb-10 font-medium">
                Empowering the Great Commission through Data-Driven Outreach.
            </p>

            <!-- Action Buttons -->
            <div class="space-y-3 sm:space-y-4">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="block w-full py-4 text-center bg-white text-brand-primary font-bold text-lg rounded-xl shadow-lg hover:bg-brand-off-white transform hover:-translate-y-1 transition duration-200">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="block w-full py-4 text-center bg-brand-accent text-brand-dark-text font-bold text-lg rounded-xl shadow-lg hover:bg-gold-400 transform hover:-translate-y-1 transition duration-200 border-b-4 border-gold-700 active:border-b-0 active:translate-y-0">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <div class="relative flex py-2 items-center">
                                <div class="flex-grow border-t border-white/30"></div>
                                <span class="flex-shrink-0 mx-4 text-brand-secondary text-sm font-semibold uppercase tracking-wider">New Here?</span>
                                <div class="flex-grow border-t border-white/30"></div>
                            </div>

                            <a href="{{ route('register') }}" class="block w-full py-4 text-center bg-brand-primary/80 border-2 border-brand-accent text-white font-bold text-lg rounded-xl hover:bg-brand-primary transition duration-200">
                                Join the Movement
                            </a>
                        @endif
                    @endauth
                @endif
            </div>
            
            <!-- Footer -->
            <x-footer variant="dark" />
        </div>
    </div>
</body>
</html>
