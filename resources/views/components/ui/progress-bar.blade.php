@props([
    'value' => 0,
    'max' => 100,
    'color' => 'bg-primary',
    'height' => 'h-2',
])

@php
    $percent = $max > 0 ? min(100, max(0, ($value / $max) * 100)) : 0;
@endphp

<div class="w-full bg-surface-container-highest rounded-full overflow-hidden {{ $height }}">
    <div class="{{ $color }} h-full rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
</div>
