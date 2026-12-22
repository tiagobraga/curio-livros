@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-border-subtle rounded-2xl sm:rounded-3xl p-8 sm:p-10 text-center space-y-3']) }}>
    @isset($icon)
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-surface-muted text-ink-muted mx-auto">
            {{ $icon }}
        </div>
    @else
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-surface-muted text-ink-muted mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-7 h-7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
            </svg>
        </div>
    @endisset

    <h3 class="text-base font-bold text-ink">{{ $title }}</h3>

    @if($description)
        <p class="text-xs sm:text-sm text-ink-muted max-w-sm mx-auto leading-relaxed">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="pt-2 flex flex-wrap items-center justify-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
