@props([
    'href' => null,
    'disabled' => false,
])

@php
    $classes = 'px-6 py-5 ' . ($disabled ? 'opacity-60' : '');
@endphp

@if ($href && !$disabled)
    <tr {{ $attributes->merge(['class' => $classes]) }}>
        <td colspan="{{ $attributes->get('colspan') ?? '100%' }}">
            <a href="{{ $href }}" class="block hover:bg-surface-variant/20 transition-all">
                {{ $slot }}
            </a>
        </td>
    </tr>
@else
    <tr {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </tr>
@endif
