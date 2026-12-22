@props([
    'title',
    'subtitle' => null,
    'open' => false,
])

<details {{ $open ? 'open' : '' }} {{ $attributes->merge(['class' => 'group bg-surface border border-border-subtle rounded-2xl sm:rounded-3xl shadow-xs overflow-hidden']) }}>
    <summary class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 min-h-[48px] cursor-pointer select-none list-none hover:bg-surface-subtle/60 transition">
        <div class="min-w-0">
            <span class="block text-sm font-bold text-ink">{{ $title }}</span>
            @if($subtitle)
                <span class="block text-xs text-ink-muted mt-0.5">{{ $subtitle }}</span>
            @endif
        </div>
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-ink-muted flex-shrink-0 transition-transform duration-200 group-open:rotate-180">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </summary>
    <div class="px-4 sm:px-6 pb-5 pt-2 border-t border-border-subtle/70">
        {{ $slot }}
    </div>
</details>
