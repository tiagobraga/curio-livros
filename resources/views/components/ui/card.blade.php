@props([
    'padding' => 'md',
    'interactive' => false,
    'as' => 'div',
])

@php
    $paddingClasses = match ($padding) {
        'none' => '',
        'sm' => 'p-4',
        'lg' => 'p-6 sm:p-8',
        default => 'p-5 sm:p-6',
    };

    $interactiveClasses = $interactive
        ? 'hover:border-border-strong hover:shadow-sm transition duration-150'
        : '';

    $classes = trim("bg-surface border border-border-subtle rounded-2xl sm:rounded-3xl shadow-xs {$paddingClasses} {$interactiveClasses}");
@endphp

<{{ $as }} {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</{{ $as }}>
