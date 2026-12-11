<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0060af">
    <title>{{ config('app.name', 'PAYDUE') }} - Logistics Assistant</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="app-shell" x-data="{ mobileNav: false }">
    <div wire:loading.delay class="app-loading-bar fixed inset-x-0 top-0 z-[9999] h-1" aria-live="polite"></div>

    @php
        $__toasts = [];
        if (session()->has('success')) {
            $__toasts[] = ['id' => 'sess-success', 'type' => 'success', 'title' => 'Berhasil', 'message' => session('success'), 'timeout' => 4500];
        }
        if (session()->has('error')) {
            $__toasts[] = ['id' => 'sess-error', 'type' => 'error', 'title' => 'Akses ditolak', 'message' => session('error'), 'timeout' => 5000];
        }
    @endphp
    <div x-data="{
        toasts: @js($__toasts),
        addToast(detail) { this.toasts.push({ id: 'lw-' + Date.now() + '-' + Math.floor(Math.random() * 10000), show: true, timeout: detail.timeout ?? 4500, ...detail }); },
        dismiss(id) { const toast = this.toasts.find(t => t.id === id); if (!toast) return; toast.show = false; setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 200); }
    }" x-on:gista-toast.window="addToast($event.detail)" class="app-toast-region fixed right-4 top-4 z-[100] flex w-full max-w-sm flex-col gap-2 pointer-events-none" aria-live="polite">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="toast.show" x-init="setTimeout(() => dismiss(toast.id), toast.timeout)" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-2" :class="toast.type === 'error' ? 'app-toast--error' : 'app-toast--success'" class="app-toast pointer-events-auto flex items-start gap-3 p-4">
                <div class="app-toast__icon shrink-0" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <template x-if="toast.type === 'error'"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></template>
                        <template x-if="toast.type !== 'error'"><path d="M5 13l4 4L19 7" /></template>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="app-toast__title" x-text="toast.title"></p>
                    <p class="app-toast__message" x-text="toast.message"></p>
                </div>
                <button @click="dismiss(toast.id)" class="app-icon-button" title="Tutup pemberitahuan" type="button">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </template>
    </div>

    @php
        $authUser = auth()->user();
        $canCreatePayment = $authUser?->isOperator() ?? false;
        $canApprove = ($authUser?->isChecker() ?? false) || ($authUser?->isSpv1() ?? false);
        $canViewReport = ($authUser?->isSpv1() ?? false) || ($authUser?->isSpv2() ?? false);
        $canViewDashboard = $authUser?->isSpv2() ?? false;
        
        $pendingCount = $canApprove ? \App\Backend\Models\PaymentDocument::inboxFor($authUser)->count() : 0;
    @endphp

    <div class="flex min-h-screen print:block">
        <div x-show="mobileNav" @click="mobileNav = false" x-transition.opacity class="app-nav-scrim fixed inset-0 z-30 md:hidden print:hidden"></div>
        <aside class="app-sidebar fixed inset-y-0 left-0 z-40 flex -translate-x-full flex-col print:hidden md:sticky md:translate-x-0" :class="mobileNav ? 'translate-x-0' : '-translate-x-full'">
            <div class="app-sidebar__mast">
                <a href="{{ route('payment.index') }}" class="app-wordmark">Logistics Assistant</a>
                <p class="app-sidebar__product">Pembayaran eksternal</p>
                <div class="app-sidebar__identity">
                    <p class="truncate font-semibold">{{ auth()->user()?->name ?? 'User' }}</p>
                    <p class="truncate">{{ auth()->user()?->unit_kerja ?? 'Internal BCA' }}</p>
                    <span>{{ strtoupper(auth()->user()?->role ?? 'GUEST') }} · NIP {{ auth()->user()?->nip ?? '-' }}</span>
                </div>
            </div>

            <nav class="app-sidebar__nav" aria-label="Navigasi utama">
                <a href="{{ route('payment.index') }}" class="app-sidebar__link {{ request()->routeIs('payment.index') && request('filter') !== 'incomplete' ? 'is-current' : '' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    List pembayaran tagihan
                </a>
                @if($canCreatePayment)
                    <a href="{{ route('payment.select-type') }}" class="app-sidebar__link {{ request()->routeIs('payment.select-type') || request()->routeIs('payment.create') ? 'is-current' : '' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Buat pembayaran tagihan
                    </a>
                    <a href="{{ route('payment.index', ['filter' => 'incomplete']) }}" class="app-sidebar__link {{ request()->routeIs('payment.index') && request('filter') === 'incomplete' ? 'is-current' : '' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 00-2 2m-3 7h3m-3 4h3" /></svg>
                        Dokumen incomplete
                    </a>
                @endif
                @if($canViewReport)
                    <a href="{{ route('report.jatuh-tempo') }}" class="app-sidebar__link {{ request()->routeIs('report.jatuh-tempo') ? 'is-current' : '' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        Report pembayaran
                    </a>
                @endif
                @if($canApprove || $canViewDashboard)
                    <p class="app-sidebar__section">Persetujuan dan monitoring</p>
                    @if($canApprove)
                        <a href="{{ route('inbox') }}" class="app-sidebar__link {{ request()->routeIs('inbox') ? 'is-current' : '' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            <span class="flex-1">Inbox persetujuan</span>
                            @if($pendingCount > 0)<span class="app-nav-count">{{ $pendingCount }}</span>@endif
                        </a>
                    @endif
                    @if($canViewDashboard)
                        <a href="{{ route('dashboard.payment') }}" class="app-sidebar__link {{ request()->routeIs('dashboard.payment') ? 'is-current' : '' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            Dashboard payment
                        </a>
                    @endif
                @endif
            </nav>

            <div class="app-sidebar__footer">
                @if(app()->environment('local'))
                    <details class="app-role-switcher">
                        <summary>Ganti role demo</summary>
                        <div>
                            @foreach(['operator' => 'Operator', 'checker' => 'Checker', 'spv1' => 'SPV 1', 'spv2' => 'SPV 2'] as $role => $label)
                                <form method="POST" action="{{ route('demo.switch-role', $role) }}">
                                    @csrf
                                    <button type="submit" class="{{ auth()->user()?->role === $role ? 'is-current' : '' }}">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                    </details>
                @endif
                <div class="flex items-center justify-end gap-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="app-icon-button" title="Keluar">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="app-main min-w-0 flex-1 print:block">
            <header class="app-header print:hidden">
                <div class="flex min-w-0 items-center gap-3">
                    <button @click="mobileNav = !mobileNav" class="app-icon-button md:hidden" title="Buka navigasi" type="button" :aria-expanded="mobileNav.toString()">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="app-header__greeting">Selamat {{ now()->hour < 12 ? 'pagi' : (now()->hour < 15 ? 'siang' : (now()->hour < 18 ? 'sore' : 'malam')) }}, {{ auth()->user()?->name ?? 'User' }}</h1>
                        <p class="app-header__context">Logistics Assistant / Pembayaran eksternal</p>
                    </div>
                </div>
                <div class="app-header__meta">
                    <span>Cabang {{ auth()->user()?->kode_cabang ?? '0971' }}</span>
                    <span>{{ date('d M Y') }}</span>
                </div>
            </header>
            <div class="flex-1 print:p-0">
                {{ $slot }}
            </div>
        </main>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
