<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.seo', [
            'seoTitle' => $seoTitle ?? null,
            'seoDescription' => $seoDescription ?? 'Secure ministry operations dashboard for outreach tracking and reporting.',
            'seoNoIndex' => $seoNoIndex ?? true,
        ])
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">

        <!-- PWA Manifest -->
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        
        <!-- Theme Color -->
        <meta name="theme-color" content="#006400">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        
        <!-- Apple Touch Icon -->
        <link rel="apple-touch-icon" href="{{ asset('images/icon-192x192.png') }}">
        <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('images/icon-152x152.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/icon-192x192.png') }}">
        
        <!-- iOS Meta Tags -->
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="LB Hub">
        
        <!-- Android Chrome -->
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="application-name" content="Light Bearers Hub">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.google-tag')
    </head>
    <body class="font-sans antialiased bg-[#f4f6f8] text-gray-800">
        <!-- Sidebar -->
        <x-sidebar />

        <!-- Main Content Area -->
        <div class="lg:ml-64 transition-all duration-300">
            <!-- Top Navigation -->
            <x-top-nav />

            @if(session('success') || session('error'))
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                    @if(session('success'))
                        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                            {{ session('success') }}
                            @if(session('export_download_url'))
                                <a href="{{ session('export_download_url') }}" class="ml-2 font-semibold underline">
                                    Download when ready
                                </a>
                            @endif
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="mt-2 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ session('error') }}
                        </div>
                    @endif
                </div>
            @endif

            @if(session('view_as_role'))
                <div class="bg-amber-100 border-b border-amber-300 px-4 py-3">
                    <div class="max-w-7xl mx-auto text-sm">
                        <div class="text-amber-900">
                            You are currently viewing as
                            <span class="font-semibold">
                                {{ \App\Models\Role::where('name', session('view_as_role'))->value('label') ?? str_replace('_', ' ', (string) session('view_as_role')) }}
                            </span>.
                        </div>
                    </div>
                </div>

                <div class="fixed bottom-4 right-4 z-50">
                    <form method="POST" action="{{ route('impersonation.stop') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center rounded-md bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-lg hover:bg-amber-700 transition">
                            Return to My Account
                        </button>
                    </form>
                </div>
            @endif

            <!-- Page Content with top padding for fixed nav -->
            <main class="pt-16 min-h-screen">
                @isset($header)
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                {{ $slot }}
            </main>

            <!-- Footer -->
            <x-footer />
            </div>
        </div>
        @stack('scripts')
        
        <!-- PWA Service Worker Registration -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js')
                        .then((registration) => {
                            console.log('✅ Service Worker registered:', registration.scope);
                            
                            // Check for updates
                            registration.addEventListener('updatefound', () => {
                                const newWorker = registration.installing;
                                newWorker.addEventListener('statechange', () => {
                                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                        // New version available
                                        if (confirm('New version available! Reload to update?')) {
                                            window.location.reload();
                                        }
                                    }
                                });
                            });
                        })
                        .catch((error) => {
                            console.error('❌ Service Worker registration failed:', error);
                        });
                });
            }

            // PWA Install Prompt
            let deferredPrompt;
            
            window.addEventListener('beforeinstallprompt', (e) => {
                // Prevent default install prompt
                e.preventDefault();
                deferredPrompt = e;
                
                // Show custom install button (you can create a UI button)
                console.log('💡 App can be installed!');
                
                // Optional: Show install banner
                showInstallPrompt();
            });
            
            function showInstallPrompt() {
                // Only show on mobile
                if (window.innerWidth <= 768 && deferredPrompt) {
                    // Create install banner
                    const installBanner = document.createElement('div');
                    installBanner.id = 'install-banner';
                    installBanner.innerHTML = `
                        <div style="position: fixed; bottom: 80px; left: 16px; right: 16px; background: #006400; color: white; padding: 16px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 9999; display: flex; align-items: center; justify-content: space-between;">
                            <div style="flex: 1;">
                                <div style="font-weight: 600; margin-bottom: 4px;">Install Light Bearers Hub</div>
                                <div style="font-size: 14px; opacity: 0.9;">Add to home screen for quick access</div>
                            </div>
                            <button onclick="installApp()" style="background: white; color: #006400; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; margin-left: 12px; cursor: pointer;">
                                Install
                            </button>
                            <button onclick="closeInstallBanner()" style="background: transparent; border: none; color: white; font-size: 24px; padding: 0 0 0 12px; cursor: pointer; line-height: 1;">
                                ×
                            </button>
                        </div>
                    `;
                    document.body.appendChild(installBanner);
                }
            }
            
            function installApp() {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then((choiceResult) => {
                        if (choiceResult.outcome === 'accepted') {
                            console.log('✅ App installed!');
                        }
                        deferredPrompt = null;
                        closeInstallBanner();
                    });
                }
            }
            
            function closeInstallBanner() {
                const banner = document.getElementById('install-banner');
                if (banner) {
                    banner.remove();
                }
            }
            
            // Track successful install
            window.addEventListener('appinstalled', () => {
                console.log('🎉 App successfully installed!');
                closeInstallBanner();
            });
        </script>
    </body>
</html>
