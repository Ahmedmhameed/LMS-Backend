@props([
    'name' => '',
    'label' => '',
    'value' => null,
    'placeholder' => '',
    'disabled' => false,
    'required' => false,
    'rows' => 4,
])

@php
    $hasError = $name && $errors->has($name);
    $errorMessage = $hasError ? $errors->first($name) : '';
@endphp

<div class="space-y-2">
    @if ($label)
        <label for="{{ $name }}" class="block font-label-md text-label-md text-on-surface-variant">
            {{ $label }}
            @if ($required)
                <span class="text-status-danger">*</span>
            @endif
        </label>
    @endif

    <textarea
        name="{{ $name }}"
        id="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @if ($disabled) disabled @endif
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full bg-surface-container border ' . ($hasError ? 'border-status-danger' : 'border-outline-variant') . ' rounded-lg px-4 py-3 text-body-md text-on-surface placeholder:text-outline focus:ring-2 focus:ring-primary focus:border-transparent transition-all outline-none resize-y disabled:opacity-50 disabled:cursor-not-allowed'
        ]) }}
    >{{ old($name, $value) }}</textarea>

    @if ($hasError)
        <p class="font-label-sm text-label-sm text-status-danger flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px]">error</span>
            {{ $errorMessage }}
        </p>
    @endif
</div>
