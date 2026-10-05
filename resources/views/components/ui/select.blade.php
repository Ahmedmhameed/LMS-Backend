@props([
    'name' => '',
    'label' => '',
    'options' => [],
    'value' => null,
    'placeholder' => 'Select an option',
    'disabled' => false,
    'required' => false,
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

    <div class="relative">
        <select
            name="{{ $name }}"
            id="{{ $name }}"
            @if ($disabled) disabled @endif
            @if ($required) required @endif
            {{ $attributes->merge([
                'class' => 'w-full bg-surface-container border ' . ($hasError ? 'border-status-danger' : 'border-outline-variant') . ' rounded-lg px-4 py-3 text-body-md text-on-surface appearance-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all outline-none disabled:opacity-50 disabled:cursor-not-allowed'
            ]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" {{ old($name, $value) == $optionValue ? 'selected' : '' }}>
                    {{ $optionLabel }}
                </option>
            @endforeach
        </select>

        <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
            <span class="material-symbols-outlined text-on-surface-variant">expand_more</span>
        </div>
    </div>

    @if ($hasError)
        <p class="font-label-sm text-label-sm text-status-danger flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px]">error</span>
            {{ $errorMessage }}
        </p>
    @endif
</div>
