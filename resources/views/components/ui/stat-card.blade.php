@props([
    'label' => '',
    'value' => null,
    'trend' => null,
    'trendDirection' => 'up',
    'icon' => null,
])

@php
    $trendColor = match ($trendDirection) {
        'up' => 'text-status-success',
        'down' => 'text-status-danger',
        default => 'text-on-surface-variant',
    };
@endphp

<div class="bg-surface-container rounded-xl border border-outline-variant/10 p-6">
    <div class="flex items-center justify-between mb-4">
        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-widest">{{ $label }}</span>
        @if ($icon)
            <span class="material-symbols-outlined text-on-surface-variant text-[20px]">{{ $icon }}</span>
        @endif
    </div>
    <div class="flex items-baseline gap-2">
        <span class="font-headline-lg text-headline-lg text-on-surface">{{ $value }}</span>
        @if ($trend !== null)
            <span class="font-label-sm text-label-sm {{ $trendColor }}">{{ $trend }}</span>
        @endif
    </div>
    {{ $slot }}
</div>
