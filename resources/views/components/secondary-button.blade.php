<button {{ $attributes->merge(['type' => 'button', 'class' => 'app-button app-button--quiet']) }}>
    {{ $slot }}
</button>
