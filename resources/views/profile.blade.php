<x-app-layout>
    <div class="app-page space-y-6">
        <header class="app-toolbar">
            <div>
                <h1 class="app-title">Profil akun</h1>
                <p class="app-subtitle">Kelola informasi akun dan keamanan akses Anda.</p>
            </div>
        </header>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <section class="app-panel p-6">
                <livewire:profile.update-profile-information-form />
            </section>
            <section class="app-panel p-6">
                <livewire:profile.update-password-form />
            </section>
        </div>

        <section class="app-panel border-[var(--color-error)] p-6">
            <livewire:profile.delete-user-form />
        </section>
    </div>
</x-app-layout>
