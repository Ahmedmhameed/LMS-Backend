@props([
    'ai' => false,
    'aiLabel' => 'AI',
    'icon' => '',
    'backgroundColor' => 'bg-surface-container-highest',
    'borderColor' => 'border-outline-variant/20',
    'color' => 'text-on-surface-variant',
    'status' => null,
    'category' => null,
])

@php
    $categoryStyles = [
        'AI' => ['bg-tertiary-container/10', 'border-tertiary-container/20', 'text-tertiary'],
        'USER' => ['bg-secondary-container/10', 'border-secondary-container/20', 'text-secondary'],
        'SECURITY' => ['bg-error-container/10', 'border-error-container/20', 'text-error'],
        'CONTENT' => ['bg-primary-container/10', 'border-primary-container/20', 'text-primary'],
    ];

    $statusStyles = [
        'draft' => ['bg-surface-container-highest/50', 'border-outline-variant/20', 'text-on-surface-variant'],
        'approved' => ['bg-secondary/10', 'border-secondary/20', 'text-secondary'],
        'archived' => ['bg-surface-variant/40', 'border-outline-variant/20', 'text-on-surface-variant'],
        'in_progress' => ['bg-tertiary/10', 'border-tertiary/20', 'text-tertiary'],
        'submitted' => ['bg-primary/10', 'border-primary/20', 'text-primary'],
        'graded' => ['bg-status-warning/10', 'border-status-warning/20', 'text-status-warning'],
        'released' => ['bg-secondary/10', 'border-secondary/20', 'text-secondary'],
        'published' => ['bg-secondary/10', 'border-secondary/20', 'text-secondary'],
        'closed' => ['bg-surface-variant/40', 'border-outline-variant/20', 'text-on-surface-variant'],
        'pending' => ['bg-status-warning/10', 'border-status-warning/20', 'text-status-warning'],
        'rejected' => ['bg-status-danger/10', 'border-status-danger/20', 'text-status-danger'],
    ];

    if ($category && isset($categoryStyles[$category])) {
        [$backgroundColor, $borderColor, $color] = $categoryStyles[$category];
    } elseif ($status && isset($statusStyles[$status])) {
        [$backgroundColor, $borderColor, $color] = $statusStyles[$status];
    }
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-sm font-medium border {$backgroundColor} {$borderColor} {$color}"]) }}>
    @if ($ai)
        <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            <span class="font-bold uppercase tracking-wider">{{ $aiLabel }}</span>
        @endif
    @else
        @if ($icon)
            <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>
        @endif
        {{ $slot }}
    @endif
</span>
