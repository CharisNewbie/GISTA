<div class="app-page max-w-7xl space-y-8 pb-16">
    <!-- Title -->
    <div class="app-toolbar">
        <h2 class="text-xl font-bold text-slate-800">Dashboard Payment Biro Pengolahan Pembayaran</h2>
        <p class="text-xs text-slate-500 mt-1">Monitoring jadwal jatuh tempo pembayaran eksternal dan verifikasi akhir (Approval 2)</p>
    </div>

    <!-- Metrics (PDF Page 35) -->
    <section class="app-panel p-6 space-y-6">
        <div class="flex flex-col gap-3 border-b border-gista-100 pb-3 lg:flex-row lg:items-center lg:justify-between">
            <h3 class="text-sm font-bold text-slate-800">Pembayaran eksternal: status jatuh tempo</h3>
            <div class="flex flex-wrap gap-x-4 gap-y-2 text-[11px] font-medium text-slate-500">
                <span>Waiting For Approval</span>
                <span>Pending</span>
                <span>Waiting For Cancellation</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-gista-200">
            <div class="py-5 md:px-5 md:py-0 md:first:pl-0">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Jatuh Tempo Hari Ini</p>
                        <p class="text-[10px] text-slate-500">{{ now()->format('d F Y') }}</p>
                    </div>
                    <span class="text-right text-xs font-bold text-slate-500">Total Transaksi<br><strong class="text-slate-800 text-lg font-mono">{{ $todayCount }}</strong></span>
                </div>
                <div class="mt-5 space-y-2 text-xs text-slate-600">
                    <div class="flex justify-between"><span>Approval</span><span class="font-mono font-bold">{{ $todayCount }}</span></div>
                    <div class="flex justify-between"><span>Pending</span><span class="font-mono font-bold">0</span></div>
                    <div class="flex justify-between"><span>Cancellation</span><span class="font-mono font-bold">0</span></div>
                </div>
            </div>
            <div class="py-5 md:px-5 md:py-0">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Jatuh Tempo H+1</p>
                        <p class="text-[10px] text-slate-500">{{ now()->addDay()->format('d F Y') }}</p>
                    </div>
                    <span class="text-right text-xs font-bold text-slate-500">Total Transaksi<br><strong class="text-slate-800 text-lg font-mono">{{ $h1Count }}</strong></span>
                </div>
                <div class="mt-5 space-y-2 text-xs text-slate-600">
                    <div class="flex justify-between"><span>Approval</span><span class="font-mono font-bold">{{ $h1Count }}</span></div>
                    <div class="flex justify-between"><span>Pending</span><span class="font-mono font-bold">0</span></div>
                    <div class="flex justify-between"><span>Cancellation</span><span class="font-mono font-bold">0</span></div>
                </div>
            </div>
            <div class="py-5 md:pl-5 md:py-0 md:last:pr-0">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Jatuh Tempo H+2</p>
                        <p class="text-[10px] text-slate-500">{{ now()->addDays(2)->format('d F Y') }}</p>
                    </div>
                    <span class="text-right text-xs font-bold text-slate-500">Total Transaksi<br><strong class="text-slate-800 text-lg font-mono">{{ $h2Count }}</strong></span>
                </div>
                <div class="mt-5 space-y-2 text-xs text-slate-600">
                    <div class="flex justify-between"><span>Approval</span><span class="font-mono font-bold">{{ $h2Count }}</span></div>
                    <div class="flex justify-between"><span>Pending</span><span class="font-mono font-bold">0</span></div>
                    <div class="flex justify-between"><span>Cancellation</span><span class="font-mono font-bold">0</span></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Outstanding Approval Section (PDF Page 35-37) -->
    <section class="app-panel overflow-hidden">
        <div class="p-5 border-b border-gista-100 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Outstanding Approval (Waiting for Approval 2)</h3>
                <p class="text-xs text-slate-500 mt-1">Daftar tagihan yang menunggu persetujuan tim Biro Payment</p>
            </div>
            <span class="text-xs font-bold px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full">
                {{ $outstanding->count() }} Dokumen Menunggu
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="app-table w-full text-left text-xs">
                <thead>
                    <tr>
                        <th class="py-3 px-4">No. Dokumen</th>
                        <th class="py-3 px-4">No. PO Referensi</th>
                        <th class="py-3 px-4">Vendor</th>
                        <th class="py-3 px-4 text-right">Nilai Total Tagihan</th>
                        <th class="py-3 px-4 text-center">Jatuh Tempo</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gista-100 text-slate-700">
                    @forelse($outstanding as $doc)
                        <tr>
                            <td class="py-3 px-4 font-mono font-bold text-gista-600">{{ $doc->optg_number }}</td>
                            <td class="py-3 px-4 font-mono">{{ $doc->po_number }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $doc->vendor_name }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-800">IDR {{ number_format($doc->total_payment, 2, ',', '.') }}</td>
                            <td class="py-3 px-4 text-center font-mono text-slate-600">{{ $doc->due_date?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 text-center">
                                <a href="{{ route('payment.show', $doc->id) }}" class="app-button inline-flex items-center">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">Tidak ada dokumen outstanding menunggu persetujuan Approval 2.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>