@props([
    'header' => [],
    'striped' => false,
    'hoverable' => true,
])

@php
    $tableClasses = 'w-full text-left';
    $headerClasses = 'bg-surface-container-low/50';
    $rowClasses = $hoverable ? 'hover:bg-surface-variant/20 transition-all cursor-pointer' : '';
    $stripedClasses = $striped ? 'even:bg-surface-container/50' : '';
@endphp

<div class="bg-surface-container border border-outline-variant/10 rounded-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table {{ $attributes->merge(['class' => $tableClasses]) }}>
            @if (!empty($header))
                <thead>
                    <tr {{ $attributes->merge(['class' => $headerClasses]) }}>
                        @foreach ($header as $column)
                            <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider {{ $column['class'] ?? '' }}">
                                {{ $column['label'] ?? '' }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif

            <tbody class="divide-y divide-outline-variant/5">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
