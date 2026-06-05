@props(['active' => false])

@php
$classes = ($active ?? false)
            ? 'group flex items-center px-4 py-3 text-sm font-semibold text-[#006400] bg-gray-50 border-l-4 border-[#006400] -ml-3 pl-5 transition-all duration-200'
            : 'group flex items-center px-4 py-3 text-sm font-medium text-gray-500 hover:text-[#006400] hover:bg-gray-50/50 border-l-4 border-transparent -ml-3 pl-5 transition-all duration-200';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
