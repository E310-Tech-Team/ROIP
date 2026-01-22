@props(['variant' => 'light'])

<footer {{ $attributes->merge(['class' => 'mt-auto ' . ($variant === 'dark' ? 'bg-transparent text-white' : 'bg-white shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] border-t-4 border-brand-accent')]) }}>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 flex flex-col items-center">
        <!-- Brand Element -->
        <div class="flex items-center space-x-2 mb-4 {{ $variant === 'dark' ? 'opacity-90' : 'opacity-60 grayscale hover:grayscale-0 hover:opacity-100' }} transition-all duration-500 cursor-default">
            <img src="{{ asset('images/logo.png') }}" class="h-8 w-auto" alt="Logo">
            <span class="font-bold tracking-tight {{ $variant === 'dark' ? 'text-white' : 'text-gray-700' }}">Light Bearers Hub</span>
        </div>
        
        <!-- Copyright -->
        <p class="text-center text-sm font-medium {{ $variant === 'dark' ? 'text-white/70' : 'text-gray-500' }}">
            &copy; {{ date('Y') }} Reach4Christ. All rights reserved.
        </p>
        
        <!-- Tagline -->
        <p class="text-center text-[10px] uppercase tracking-widest mt-3 font-semibold {{ $variant === 'dark' ? 'text-brand-accent' : 'text-brand-primary/60' }}">
            Expanding the Kingdom, One Outreach at a Time
        </p>
    </div>
</footer>
