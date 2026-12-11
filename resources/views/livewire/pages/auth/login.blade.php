<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
    public function quickLogin(string $email): void
    {
        $this->form->email = $email;
        $this->form->password = 'password';
        $this->login();
    }
}; ?>

<div class="space-y-6">
    <!-- Session Status -->
    <x-auth-session-status class="rounded-lg border border-[var(--color-rule)] bg-[var(--color-paper-2)] px-3 py-2 text-sm text-[color:var(--color-ink)]" :status="session('status')" />

    <header class="border-b border-[var(--color-rule)] pb-5">
        <h2 class="text-2xl font-semibold text-[color:var(--color-ink)]">Logistics Assistant</h2>
        <p class="mt-1 text-sm text-[color:var(--color-muted)]">Pembayaran Eksternal V.1.0</p>
    </header>

    <!-- Quick Demo Logins -->
    <section class="space-y-3 border-b border-[var(--color-rule)] pb-5" aria-label="Quick login demo">
        <p class="text-sm font-medium text-[color:var(--color-ink-2)]">Quick Login Demo (Password: password)</p>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <button type="button" wire:click="quickLogin('operator')" class="app-button--quiet min-w-0 justify-start text-left">
                1. Operator (Input)
            </button>
            <button type="button" wire:click="quickLogin('checker')" class="app-button--quiet min-w-0 justify-start text-left">
                2. Checker (Review)
            </button>
            <button type="button" wire:click="quickLogin('spv1')" class="app-button--quiet min-w-0 justify-start text-left">
                3. SPV 1 (Unit Kerja)
            </button>
            <button type="button" wire:click="quickLogin('spv2')" class="app-button--quiet min-w-0 justify-start text-left">
                4. SPV 2 (Biro Payment)
            </button>
        </div>
    </section>

    <form wire:submit="login" class="space-y-5">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" class="text-[color:var(--color-ink)]" :value="__('User ID')" />
            <x-text-input wire:model="form.email" id="email" class="app-input mt-1.5 block w-full" type="text" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" class="text-[color:var(--color-ink)]" :value="__('Password')" />

            <x-text-input wire:model="form.password" id="password" class="app-input mt-1.5 block w-full"
                          type="password"
                          name="password"
                          required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div>
            <x-primary-button type="submit" class="app-button w-full">
                {{ __('Sign In') }}
            </x-primary-button>
        </div>
    </form>
</div>
