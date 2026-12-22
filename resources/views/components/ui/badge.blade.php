@props([
    'tone' => 'neutral',
    'size' => 'sm',
])

@php
    $toneClasses = match ($tone) {
        'primary' => 'bg-primary/10 text-primary border-primary/20',
        'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-900 border-amber-200',
        'danger' => 'bg-red-50 text-red-700 border-red-200',
        'info' => 'bg-blue-50 text-blue-800 border-blue-200',
        default => 'bg-surface-muted text-ink-secondary border-border-subtle',
    };

    $sizeClasses = match ($size) {
        'xs' => 'text-[10px] px-2 py-0.5',
        default => 'text-xs px-2.5 py-0.5',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 font-semibold rounded-full border whitespace-nowrap {$toneClasses} {$sizeClasses}"]) }}>
    {{ $slot }}
</span>
