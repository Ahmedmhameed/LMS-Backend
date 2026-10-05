@props([
    'align' => 'left',
    'colspan' => null,
])

@php
    $alignClasses = [
        'left' => 'text-left',
        'center' => 'text-center',
        'right' => 'text-right',
    ];
@endphp

<td
    {{ $attributes->merge([
        'class' => 'px-6 py-5 ' . ($alignClasses[$align] ?? $alignClasses['left']),
        'colspan' => $colspan,
    ]) }}
>
    {{ $slot }}
</td>
