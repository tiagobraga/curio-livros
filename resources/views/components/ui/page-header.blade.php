@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => null,
])

<div {{ $attributes->merge(['class' => 'space-y-2.5']) }}>
    @if($backUrl)
        <div>
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-primary transition py-1">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>{{ $backLabel ?: __('Voltar') }}</span>
            </a>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink leading-tight">{{ $title }}</h1>
            @if($subtitle)
                <p class="text-sm text-ink-muted mt-1 leading-relaxed">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
