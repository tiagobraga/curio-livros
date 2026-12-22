@props([
    'id',
    'headingId' => null,
    'maxWidth' => 'max-w-md',
])

<div id="{{ $id }}"
     role="dialog"
     aria-modal="true"
     @if($headingId) aria-labelledby="{{ $headingId }}" @endif
     {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs hidden sm:p-4']) }}>
    <div class="bg-surface border border-border-subtle rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 {{ $maxWidth }} w-full shadow-2xl max-h-[92vh] overflow-y-auto pb-safe">
        {{ $slot }}
    </div>
</div>
