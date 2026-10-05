@props([
    'variant' => 'primary',
    'size' => 'md',
    'disabled' => false,
    'href' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 font-label-md font-semibold rounded-lg transition-all duration-200 active:scale-95 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-background';

    $variants = [
        'primary' => 'bg-primary text-on-primary shadow-lg shadow-primary/10 hover:brightness-110 focus:ring-primary',
        'secondary' => 'bg-secondary text-on-secondary shadow-lg shadow-secondary/10 hover:brightness-110 focus:ring-secondary',
        'danger' => 'bg-error text-on-error shadow-lg shadow-error/10 hover:brightness-110 focus:ring-error',
        'ghost' => 'bg-transparent text-on-surface border border-outline-variant hover:bg-surface-container-high focus:ring-outline',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-label-sm',
        'md' => 'px-5 py-2.5 text-label-md',
        'lg' => 'px-6 py-3 text-label-lg',
    ];

    $classes = trim($baseClasses . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']));

    if ($disabled) {
        $classes .= ' opacity-50 cursor-not-allowed pointer-events-none';
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'button']) }} {{ $disabled ? 'disabled' : '' }}>
        {{ $slot }}
    </button>
@endif
