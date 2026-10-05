@props([
    'aiScore' => null,
    'aiMaxScore' => null,
    'aiLabel' => 'AI Generated',
    'aiBadgeVariant' => 'default',
    'humanLabel' => null,
    'showDivider' => true,
])

@php
    $aiBadgeClasses = [
        'default' => 'bg-tertiary-container/15 text-tertiary border border-tertiary/20',
        'graded' => 'bg-tertiary-container/10 border border-tertiary/20 text-tertiary',
        'generated' => 'bg-tertiary-container/15 text-tertiary border border-tertiary/20',
    ];
    $badgeClass = $aiBadgeClasses[$aiBadgeVariant] ?? $aiBadgeClasses['default'];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-outline-variant/10 bg-surface-container overflow-hidden']) }}>
    {{-- AI Header Badge --}}
    <div class="flex items-center justify-between px-6 py-4 border-b border-outline-variant/10">
        <div class="flex items-center gap-3">
            <span class="flex items-center gap-1.5 px-3 py-1 rounded-full font-label-sm text-label-sm {{ $badgeClass }}">
                <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
                {{ $aiLabel }}
            </span>
            @if (!empty($slot->humanLabel))
                <span class="font-label-sm text-label-sm text-on-surface-variant">{{ $humanLabel }}</span>
            @endif
        </div>
        @if ($aiScore !== null && $aiMaxScore !== null)
            <div class="flex items-baseline gap-1">
                <span class="text-2xl font-extrabold text-tertiary">{{ $aiScore }}</span>
                <span class="text-on-surface-variant font-label-sm">/ {{ $aiMaxScore }}</span>
            </div>
        @endif
    </div>

    {{-- Comparison Content --}}
    <div class="grid grid-cols-1 {{ $showDivider ? 'md:grid-cols-2' : '' }} {{ $showDivider ? 'divide-y md:divide-y-0 md:divide-x divide-outline-variant/10' : '' }}">
        {{-- AI Content Pane --}}
        <div class="p-6 space-y-4">
            @if (isset($aiContent))
                <div class="space-y-3">
                    <h4 class="font-label-md text-label-md text-tertiary flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                        {{ $aiLabel }} Output
                    </h4>
                    <div class="bg-surface-container-low rounded-lg p-4 border border-outline-variant/5 font-body-sm text-body-sm text-on-surface leading-relaxed">
                        {{ $aiContent }}
                    </div>
                </div>
            @endif

            @if (isset($aiFeedback))
                <div class="space-y-3">
                    <h4 class="font-label-md text-label-md text-on-surface-variant flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">psychology</span>
                        AI Feedback
                    </h4>
                    <div class="space-y-2">
                        {{ $aiFeedback }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Human Content Pane --}}
        @if (isset($humanContent) || $slot->isNotEmpty())
            <div class="p-6 space-y-4 {{ $showDivider ? '' : 'border-t border-outline-variant/10' }}">
                @if (!empty($humanLabel))
                    <h4 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">
                        {{ $humanLabel }}
                    </h4>
                @endif
                <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-lg p-4 font-body-sm text-body-sm text-on-surface leading-relaxed">
                    {{ $humanContent ?? $slot }}
                </div>
            </div>
        @endif
    </div>

    {{-- Actions Slot (for approve/reject buttons, etc.) --}}
    @if ($slot->isNotEmpty())
        <div class="px-6 py-4 bg-surface-container-high/50 border-t border-outline-variant/10 flex items-center justify-between">
            {{ $slot }}
        </div>
    @endif
</div>
