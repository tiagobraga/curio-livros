@props([
    'label' => null,
    'for' => null,
    'required' => false,
    'hint' => null,
    'error' => null,
])

@php
    $resolvedError = null;
    if ($error) {
        if ($errors->has($error)) {
            $resolvedError = $errors->first($error);
        } elseif (!str_contains($error, ' ') && $errors->isEmpty()) {
            $resolvedError = null;
        } elseif (str_contains($error, ' ')) {
            $resolvedError = $error;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if($label)
        <label @if($for) for="{{ $for }}" @endif class="block text-xs font-semibold text-ink-secondary">
            {{ $label }}
            @if($required)
                <span class="text-red-600 ml-0.5">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if($hint)
        <p class="text-[11px] text-ink-muted leading-snug">{{ $hint }}</p>
    @endif

    @if($resolvedError)
        <p class="text-xs font-medium text-red-600">{{ $resolvedError }}</p>
    @endif
</div>
