@props([
    'src' => null,
    'alt' => '',
    'size' => 'md',
    'aspect' => 'aspect-[2/3]',
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-10 rounded-lg',
        'sm' => 'w-14 rounded-xl',
        'lg' => 'w-28 sm:w-44 rounded-2xl',
        'full' => 'w-full rounded-xl',
        default => 'w-20 rounded-xl',
    };
@endphp

<div {{ $attributes->merge(['class' => "relative overflow-hidden border border-border-subtle bg-surface-muted flex-shrink-0 flex items-center justify-center {$sizeClasses} {$aspect}"]) }}>
    @if($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" class="w-full h-full object-cover">
    @else
        <div class="flex flex-col items-center justify-center text-ink-muted/60 p-2 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" class="{{ $size === 'xs' ? 'w-5 h-5' : 'w-7 h-7' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
            </svg>
            @if(!in_array($size, ['xs', 'sm']))
                <span class="text-[9px] font-semibold uppercase tracking-wide mt-1 leading-tight">{{ __('Sem capa') }}</span>
            @endif
        </div>
    @endif

    {{ $slot }}
</div>
