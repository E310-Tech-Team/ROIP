<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.seo', [
            'seoTitle' => $seoTitle ?? null,
            'seoDescription' => $seoDescription ?? 'Sign in and manage your Reach4Christ Hub account.',
            'seoNoIndex' => $seoNoIndex ?? true,
        ])
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.google-tag')
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col justify-between pt-6 sm:pt-0 relative bg-gray-50">
            
            <!-- Background Elements -->
            <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-br from-brand-primary via-brand-dark-green to-primary-900 opacity-100 z-0 fixed"></div>
            <div class="absolute top-0 left-0 w-full h-full opacity-20 z-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] fixed"></div>
            
            <!-- Animated Blobs -->
            <div class="absolute top-1/4 -left-20 w-80 h-80 bg-brand-accent/20 rounded-full blur-3xl animate-blob"></div>
            <div class="absolute bottom-1/4 -right-20 w-96 h-96 bg-brand-secondary/10 rounded-full blur-3xl animate-blob animation-delay-2000"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-white/5 rounded-full blur-3xl animate-blob animation-delay-4000"></div>

            <div class="relative z-10 flex flex-col items-center flex-grow justify-center px-4 py-12">
                <a href="/" class="mb-8 transform hover:scale-110 transition duration-300">
                    <div class="h-24 w-24 bg-white rounded-full flex items-center justify-center shadow-2xl border-4 border-brand-accent p-2">
                        <img src="{{ asset('images/logo.png') }}" alt="Reach4Christ Logo" class="h-full w-full object-contain">
                    </div>
                </a>

                <div class="w-full sm:max-w-md mt-4 px-8 py-10 bg-white/95 backdrop-blur-md shadow-[0_20px_50px_rgba(0,0,0,0.3)] overflow-hidden sm:rounded-2xl border border-white/20">
                    {{ $slot }}
                </div>
            </div>

            <x-footer class="relative z-10 !bg-white/90 backdrop-blur-sm border-t-0" />
        </div>
    </body>
</html>
