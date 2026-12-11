<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-5">
    <header>
        <h2 class="text-lg font-semibold text-[color:var(--color-error)]">Hapus akun</h2>
        <p class="mt-1 max-w-3xl text-sm text-[color:var(--color-ink-2)]">Penghapusan akun bersifat permanen. Unduh data yang perlu Anda simpan sebelum melanjutkan.</p>
    </header>

    <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')" class="border border-[var(--color-error)] bg-[var(--color-error)] text-white">
        Hapus akun
    </x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="app-modal p-6">
            <h2 class="text-lg font-semibold text-[color:var(--color-ink)]">Hapus akun ini?</h2>
            <p class="mt-2 text-sm text-[color:var(--color-ink-2)]">Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.</p>

            <div class="mt-6">
                <x-input-label for="password" value="Kata sandi" class="text-[color:var(--color-ink)]" />
                <x-text-input wire:model="password" id="password" name="password" type="password" class="app-input mt-1.5 block w-full" placeholder="Kata sandi" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')" class="app-button app-button--quiet">Batal</x-secondary-button>
                <x-danger-button class="border border-[var(--color-error)] bg-[var(--color-error)] text-white">Hapus akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
