@props([
    'label',
    'value',
    'tone' => 'neutral',
    'href' => null,
])

@php
    $valueClass = match ($tone) {
        'primary' => 'text-primary',
        'success' => 'text-emerald-700',
        'warning' => 'text-amber-700',
        'danger' => 'text-red-600',
        'info' => 'text-blue-700',
        default => 'text-ink',
    };
    $borderClass = match ($tone) {
        'danger' => 'border-red-200 bg-red-50/40',
        default => 'border-border-subtle bg-surface',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => "block rounded-2xl border p-4 shadow-xs {$borderClass} " . ($href ? 'hover:border-border-strong transition' : '')]) }}>
    <span class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted truncate">{{ $label }}</span>
    <span class="block text-2xl sm:text-3xl font-bold mt-1 {{ $valueClass }}">{{ $value }}</span>
</{{ $tag }}>
