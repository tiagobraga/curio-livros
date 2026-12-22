@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'fullWidth' => false,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 font-semibold transition duration-150 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer select-none whitespace-nowrap';

    $variantClasses = match ($variant) {
        'secondary' => 'bg-surface hover:bg-surface-subtle text-ink border border-border-subtle shadow-xs',
        'subtle' => 'bg-surface-muted/80 hover:bg-surface-muted text-ink border border-border-subtle/70',
        'ghost' => 'bg-transparent hover:bg-surface-muted/70 text-ink-secondary hover:text-ink',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white shadow-sm',
        'danger-outline' => 'bg-red-50 hover:bg-red-100 text-red-700 border border-red-200',
        'whatsapp' => 'bg-whatsapp hover:bg-whatsapp-hover text-white shadow-sm',
        'amber' => 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200',
        'success-outline' => 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200',
        default => 'bg-primary hover:bg-primary-hover text-white shadow-sm',
    };

    $sizeClasses = match ($size) {
        'xs' => 'px-2.5 py-1.5 text-xs rounded-lg min-h-[32px]',
        'sm' => 'px-3.5 py-2 text-xs rounded-xl min-h-[36px]',
        'lg' => 'px-6 py-3 text-sm rounded-2xl min-h-[48px]',
        default => 'px-4 py-2.5 text-sm rounded-xl min-h-[44px]',
    };

    $widthClasses = $fullWidth ? 'w-full' : '';
    $classes = trim("{$baseClasses} {$variantClasses} {$sizeClasses} {$widthClasses}");
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
