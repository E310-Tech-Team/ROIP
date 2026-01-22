@props(['active' => false])

@php
$classes = ($active ?? false)
            ? 'flex items-center px-4 py-3 text-sm font-medium text-white bg-brand-dark-green rounded-lg mb-1 transition-all duration-200'
            : 'flex items-center px-4 py-3 text-sm font-medium text-brand-off-white hover:bg-brand-dark-green/50 hover:text-white rounded-lg mb-1 transition-all duration-200';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
