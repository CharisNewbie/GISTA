<?php

use App\Backend\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-6">
    <header class="border-b border-[var(--color-rule)] pb-5">
        <h2 class="text-2xl font-semibold text-[color:var(--color-ink)]">Create account</h2>
        <p class="mt-1 text-sm text-[color:var(--color-muted)]">Join Gista today</p>
    </header>

    <form wire:submit="register" class="space-y-5">
        <!-- Name -->
        <div>
            <x-input-label for="name" class="text-[color:var(--color-ink)]" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="app-input mt-1.5 block w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" class="text-[color:var(--color-ink)]" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="app-input mt-1.5 block w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" class="text-[color:var(--color-ink)]" :value="__('Password')" />

            <x-text-input wire:model="password" id="password" class="app-input mt-1.5 block w-full"
                          type="password"
                          name="password"
                          required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" class="text-[color:var(--color-ink)]" :value="__('Confirm Password')" />

            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="app-input mt-1.5 block w-full"
                          type="password"
                          name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div>
            <x-primary-button type="submit" class="app-button w-full">
                {{ __('Create Account') }}
            </x-primary-button>
        </div>

        <p class="text-center text-sm text-[color:var(--color-muted)]">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-[color:var(--color-accent)]" wire:navigate>Sign in</a>
        </p>
    </form>
</div>
