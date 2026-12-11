<div class="app-page max-w-4xl space-y-5">
    <header class="app-toolbar flex items-center gap-3">
        <a href="{{ route('payment.index') }}" class="app-button app-button--quiet inline-flex p-2" aria-label="Kembali ke daftar pembayaran">
            <x-icon name="arrow-left" class="w-4 h-4" />
        </a>
        <div>
            <h2 class="text-xl font-bold text-slate-800">Jenis pembayaran</h2>
            <p class="mt-0.5 text-sm text-slate-500">Pilih jenis pembayaran yang Anda inginkan</p>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Option 1: PO Register -->
        <a href="{{ route('payment.create', ['type' => 'register']) }}" class="app-panel p-5 flex flex-col justify-between border border-gista-200 hover:border-gista-600">
            <div>
                <div class="w-10 h-10 rounded-lg bg-gista-100 flex items-center justify-center text-gista-700 mb-4">
                    <x-icon name="clipboard" class="w-5 h-5" />
                </div>
                <h3 class="font-bold text-slate-800 text-sm mb-1">Pembayaran PO register</h3>
                <p class="text-xs text-slate-500">Pembayaran pengadaan barang terdaftar</p>
            </div>
            <span class="mt-6 text-xs font-semibold text-gista-700">Pilih jenis ini &rarr;</span>
        </a>

        <!-- Option 2: PO Standar (Active / Recommended) -->
        <a href="{{ route('payment.create') }}" class="app-panel p-5 flex flex-col justify-between border border-gista-200 hover:border-gista-600 relative">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-lg bg-gista-100 flex items-center justify-center text-gista-700">
                        <x-icon name="document-text" class="w-5 h-5" />
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-gista-100 text-gista-800 text-xs font-semibold">
                        Rekomendasi
                    </span>
                </div>
                <h3 class="font-bold text-slate-800 text-base mb-1">Pembayaran PO standar</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Pengajuan tagihan pengadaan barang & jasa berbasis PO Standard (POST)</p>
            </div>
            <span class="mt-6 text-xs font-semibold text-gista-700">Pilih jenis ini &rarr;</span>
        </a>

        <!-- Option 3: PO Sewa -->
        <a href="{{ route('payment.create', ['type' => 'sewa']) }}" class="app-panel p-5 flex flex-col justify-between border border-gista-200 hover:border-gista-600">
            <div>
                <div class="w-10 h-10 rounded-lg bg-gista-100 flex items-center justify-center text-gista-700 mb-4">
                    <x-icon name="building" class="w-5 h-5" />
                </div>
                <h3 class="font-bold text-slate-700 text-sm mb-1">Pembayaran PO sewa</h3>
                <p class="text-xs text-slate-500">Pembayaran termin sewa gedung & alat</p>
            </div>
            <span class="mt-6 text-xs font-semibold text-gista-700">Pilih jenis ini &rarr;</span>
        </a>
    </div>
</div>