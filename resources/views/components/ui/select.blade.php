<select {{ $attributes->merge(['class' => 'w-full bg-surface-subtle border border-border-subtle rounded-xl px-3.5 py-2.5 text-base sm:text-sm text-ink focus:outline-none focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary/15 transition duration-150 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed']) }}>
    {{ $slot }}
</select>
