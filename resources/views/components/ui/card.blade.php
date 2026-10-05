@props([
    'variant' => 'default',
    'padding' => 'md',
])

@php
    $baseClasses = 'rounded-xl border';

    $variants = [
        'default' => 'bg-surface-container border-outline-variant/10',
        'elevated' => 'bg-surface-container-high border-outline-variant/10 shadow-lg',
        'outline' => 'bg-transparent border-outline-variant/30',
        'interactive' => 'bg-surface-container border-outline-variant/10 hover:border-primary/30 hover:bg-surface-container-high transition-all duration-200',
        'tonal' => 'bg-surface-container-low border-outline-variant/10',
    ];

    $paddings = [
        'sm' => 'p-4',
        'md' => 'p-6',
        'lg' => 'p-8',
    ];

    $classes = trim($baseClasses . ' ' . ($variants[$variant] ?? $variants['default']) . ' ' . ($paddings[$padding] ?? $paddings['md']));
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    @if (isset($header))
        <div class="mb-4 pb-4 border-b border-outline-variant/5">
            {{ $header }}
        </div>
    @endif

    <div {{ $attributes->except('class')->merge(['class' => '']) }}>
        {{ $slot }}
    </div>
</div>
