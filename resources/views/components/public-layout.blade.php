@props(['seoTitle' => null, 'seoDescription' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.seo', [
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription ?? 'Reach4Christ regional team nomination.',
            'seoNoIndex' => true,
        ])
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- No analytics here: these pages hold personal data and signed links. --}}
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col relative bg-gray-50">
            <div class="fixed inset-0 bg-gradient-to-br from-brand-primary via-brand-dark-green to-primary-900 z-0"></div>

            <main class="relative z-10 flex-grow w-full max-w-2xl mx-auto px-3 sm:px-4 py-6 sm:py-10">
                <a href="/" class="flex justify-center mb-4">
                    <span class="h-16 w-16 bg-white rounded-full flex items-center justify-center shadow-xl border-4 border-brand-accent p-1.5">
                        <img src="{{ asset('images/logo.png') }}" alt="Reach4Christ Logo" class="h-full w-full object-contain">
                    </span>
                </a>
                {{ $slot }}
            </main>

            <x-footer class="relative z-10 !bg-white/90 backdrop-blur-sm border-t-0" />
        </div>
    </body>
</html>
