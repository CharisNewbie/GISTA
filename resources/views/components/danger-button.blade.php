<button {{ $attributes->merge(['type' => 'submit', 'class' => 'app-button border-[var(--color-error)] bg-[var(--color-error)] text-white hover:bg-[var(--color-error)]']) }}>
    {{ $slot }}
</button>
