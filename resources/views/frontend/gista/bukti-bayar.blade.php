<div class="app-page max-w-3xl py-6 space-y-6">
    <!-- Action buttons (Hidden on print) -->
    <div class="print:hidden app-toolbar flex items-center justify-between">
        <a href="{{ route('payment.show', $document->id) }}" class="app-button app-button--quiet inline-flex items-center gap-2">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Dokumen</span>
        </a>

        <button onclick="window.print()" class="app-button inline-flex items-center gap-2">
            <x-icon name="printer" class="w-4 h-4" />
            <span>Cetak Bukti Bayar</span>
        </button>
    </div>

    <!-- Official BCA Transfer Slip Container (PDF Page 41) -->
    <div class="app-panel border-slate-300 p-8 md:p-12 space-y-8 font-sans print:shadow-none print:border-none print:p-0">
        <!-- BCA Brand Header -->
        <div class="flex items-center justify-between gap-4 border-b-2 border-slate-800 pb-5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 bg-blue-900 flex items-center justify-center text-white font-black text-xl shrink-0">BCA</div>
                <div class="min-w-0">
                    <h1 class="text-base font-extrabold text-slate-900">PT BANK CENTRAL ASIA TBK</h1>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Bukti Transaksi Transfer Dana</p>
                </div>
            </div>
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 text-center">
                TRANSFER BERHASIL
            </span>
        </div>

        <!-- Transfer Slip Metadata Table (Matching Image247 exact field-value structure) -->
        <div class="divide-y divide-gista-100 text-xs font-medium text-slate-700">
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Tanggal</div>
                <div class="col-span-8 font-bold font-mono text-slate-900">{{ $document->paid_at ? $document->paid_at->format('d/m/Y') : now()->format('d/m/Y') }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Nomor Referensi</div>
                <div class="col-span-8 font-bold font-mono text-slate-900">{{ $document->optg_number }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Rekening Tujuan Transfer</div>
                <div class="col-span-8 font-mono font-bold text-slate-900">{{ $document->dpp_account_number ?? '1000027347' }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Nama Penerima</div>
                <div class="col-span-8 font-bold text-slate-900">{{ strtoupper($document->dpp_account_name ?? $document->vendor_name) }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Bank Penerima</div>
                <div class="col-span-8 font-bold text-slate-900">{{ $document->dpp_bank_name ?? 'PT. BANK CENTRAL ASIA Tbk.' }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Jumlah</div>
                <div class="col-span-8 font-extrabold font-mono text-base text-gista-800">{{ $document->currency }} {{ number_format($document->total_payment, 2, ',', '.') }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Terbilang</div>
                <div class="col-span-8 font-bold italic text-slate-800">{{ $terbilang }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Berita</div>
                <div class="col-span-8 font-mono text-slate-800">{{ $document->payment_notes ?? $document->po_number }}</div>
            </div>
            <div class="grid grid-cols-12 gap-2 py-3">
                <div class="col-span-4 text-slate-500">Status Pengiriman Dana</div>
                <div class="col-span-8 font-bold text-emerald-700">Transfer Berhasil</div>
            </div>
        </div>

        <!-- Official Disclaimer Footer (PDF Page 41) -->
        <div class="pt-8 border-t border-slate-200 text-center space-y-1 text-[11px] text-slate-500 italic">
            <p>This form is computer generated message and requires no signature</p>
            <p>Form ini dihasilkan dari hasil cetakan computer dan tidak memerlukan tanda tangan basah pada Form ini</p>
            <p class="pt-4 text-[10px] not-italic font-mono">Logistics Assistant, PAYDUE System, Dokumen Valid</p>
        </div>
    </div>
</div>