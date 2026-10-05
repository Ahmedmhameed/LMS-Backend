@props([
    'icon' => 'inbox',
    'title' => 'Nothing here yet',
    'description' => 'Get started by creating your first item.',
    'actionText' => null,
    'actionHref' => null,
])

<div class="flex flex-col items-center justify-center py-16 px-4 text-center">
    <div class="w-16 h-16 bg-surface-container-low rounded-full flex items-center justify-center mb-6">
        <span class="material-symbols-outlined text-on-surface-variant text-[32px]">{{ $icon }}</span>
    </div>

    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">{{ $title }}</h3>
    <p class="text-body-md text-on-surface-variant max-w-md mx-auto mb-6">{{ $description }}</p>

    @if ($actionText && $actionHref)
        <a href="{{ $actionHref }}" class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-on-primary font-label-md rounded-lg hover:brightness-110 active:scale-95 transition-all shadow-lg shadow-primary/10">
            <span class="material-symbols-outlined" data-icon="add">add</span>
            {{ $actionText }}
        </a>
    @elseif ($actionText)
        <button class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-on-primary font-label-md rounded-lg hover:brightness-110 active:scale-95 transition-all shadow-lg shadow-primary/10">
            <span class="material-symbols-outlined" data-icon="add">add</span>
            {{ $actionText }}
        </button>
    @endif
</div>
