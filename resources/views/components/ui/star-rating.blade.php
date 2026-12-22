@props([
    'rating' => 0,
    'interactive' => false,
    'name' => 'rating',
    'size' => 'sm',
    'showValue' => false,
    'allowEmpty' => false,
])

@php
    $starSize = match ($size) {
        'xs' => 'w-3.5 h-3.5',
        'lg' => 'w-8 h-8',
        'md' => 'w-6 h-6',
        default => 'w-4 h-4',
    };
    $currentVal = (int) round((float) $rating);
    $groupId = 'star-rating-' . \Illuminate\Support\Str::random(6);
@endphp

@if($interactive)
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-1']) }} data-star-group="{{ $groupId }}">
        @for($i = 1; $i <= 5; $i++)
            <label class="cursor-pointer p-0.5 rounded-lg hover:scale-110 transition-transform">
                <input type="radio"
                       name="{{ $name }}"
                       value="{{ $i }}"
                       class="sr-only"
                       {{ $currentVal === $i ? 'checked' : '' }}
                       onchange="window.__biblioSyncStars && window.__biblioSyncStars('{{ $groupId }}', {{ $i }})">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                     data-star-value="{{ $i }}"
                     class="{{ $starSize }} transition-colors {{ $i <= $currentVal ? 'text-amber-400' : 'text-border-strong' }}">
                    <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                </svg>
            </label>
        @endfor
        @if($allowEmpty)
            <button type="button"
                    onclick="window.__biblioClearStars && window.__biblioClearStars('{{ $groupId }}')"
                    class="ml-2 text-[11px] font-medium text-ink-muted hover:text-ink underline cursor-pointer">
                {{ __('Limpar') }}
            </button>
        @endif
    </div>
    @once
        <script>
            window.__biblioSyncStars = function (groupId, value) {
                const group = document.querySelector('[data-star-group="' + groupId + '"]');
                if (!group) return;
                group.querySelectorAll('[data-star-value]').forEach((svg) => {
                    const v = parseInt(svg.getAttribute('data-star-value'), 10);
                    svg.classList.toggle('text-amber-400', v <= value);
                    svg.classList.toggle('text-border-strong', v > value);
                });
            };
            window.__biblioClearStars = function (groupId) {
                const group = document.querySelector('[data-star-group="' + groupId + '"]');
                if (!group) return;
                group.querySelectorAll('input[type="radio"]').forEach((r) => { r.checked = false; });
                window.__biblioSyncStars(groupId, 0);
            };
        </script>
    @endonce
@else
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} aria-label="{{ number_format((float) $rating, 1) }} / 5">
        @for($i = 1; $i <= 5; $i++)
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                 class="{{ $starSize }} {{ $i <= $currentVal ? 'text-amber-400' : 'text-border-strong/70' }}">
                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
            </svg>
        @endfor
        @if($showValue)
            <span class="ml-1 text-xs font-semibold text-ink-muted">{{ number_format((float) $rating, 1) }}</span>
        @endif
    </div>
@endif
