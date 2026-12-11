@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-semibold text-[color:var(--color-ink)]']) }}>
    {{ $value ?? $slot }}
</label>
