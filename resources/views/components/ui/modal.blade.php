@props([
    'name' => 'modal',
    'show' => false,
    'maxWidth' => 'md',
])

@php
    $maxWidthClasses = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];
@endphp

<div
    x-data="{ open: @js($show) }"
    x-show="open"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center p-4']) }}
    @if ($name)
        x-data
        @click.self="open = false"
    @endif
>
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="open = false"></div>

    <div
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        {{ $attributes->merge([
            'class' => 'relative ' . ($maxWidthClasses[$maxWidth] ?? $maxWidthClasses['md']) . ' w-full bg-surface-container border border-outline-variant/20 rounded-xl shadow-2xl'
        ]) }}
    >
        {{ $slot }}
    </div>
</div>
