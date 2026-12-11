<div class="app-page max-w-5xl space-y-6 pb-16">
    <!-- Header (PDF Page 33) -->
    <div class="app-toolbar flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <x-icon name="mail" class="w-6 h-6 text-gista-600" />
                <span>Inbox Persetujuan Pembayaran</span>
            </h2>
            <p class="text-xs text-slate-500 mt-1">{{ now()->isoFormat('dddd, D MMMM Y HH:mm') }} WIB</p>
        </div>
        <div class="w-full sm:w-80">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nomor OPTG, vendor, deskripsi..." class="app-input w-full text-xs">
        </div>
    </div>

    <!-- Permohonan List Cards (PDF Page 33) -->
    <div class="border-y border-gista-200">
        @forelse($items as $doc)
            <a href="{{ route('payment.show', $doc->id) }}" class="block bg-white px-5 py-5 border-b border-gista-200 last:border-b-0 hover:bg-gista-50/50">
                <div class="flex flex-col gap-3 border-b border-gista-100 pb-3 mb-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <p class="text-xs text-slate-500">Permohonan persetujuan pembayaran tagihan</p>
                        <h3 class="text-base font-bold text-slate-800 mt-1 font-mono">{{ $doc->optg_number }}</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700">Baru</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700">Intranet</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            @if($doc->status === 'Pending')
                                <x-icon name="clock" class="w-3 h-3 mr-1" />
                            @elseif($doc->status === 'Correction')
                                <x-icon name="alert" class="w-3 h-3 mr-1" />
                            @else
                                <x-icon name="clock" class="w-3 h-3 mr-1" />
                            @endif
                            {{ $doc->status }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-4 text-xs">
                    <div>
                        <span class="text-slate-500">Tanggal Pengajuan</span>
                        <p class="font-medium text-slate-700 mt-1">{{ $doc->created_at->format('d/m/Y H:i:s') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Diajukan Oleh</span>
                        <p class="font-semibold text-slate-800 mt-1 truncate">{{ $doc->creator?->name }} ({{ $doc->creator?->nip }})</p>
                    </div>
                    <div>
                        <span class="text-slate-500">No. Invoice Vendor</span>
                        <p class="font-mono text-slate-700 mt-1">{{ $doc->vendor_invoice_number ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Vendor</span>
                        <p class="font-bold text-slate-800 mt-1 truncate">{{ $doc->vendor_name }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <span class="text-slate-500">Keterangan Pembayaran</span>
                        <p class="text-slate-700 mt-1">{{ $doc->description }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500 font-bold">Nilai Total Tagihan</span>
                        <p class="font-mono font-extrabold text-gista-700 text-sm mt-1">IDR {{ number_format($doc->total_payment, 2, ',', '.') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Tanggal Perlambatan</span>
                        <p class="font-mono text-slate-700 mt-1">{{ $doc->requested_due_date ? $doc->requested_due_date->format('d/m/Y') : '-' }}</p>
                    </div>

                    @if($doc->delay_reason)
                        <div class="md:col-span-4 border-l-2 border-amber-400 bg-amber-50 px-3 py-2.5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-amber-800 font-semibold">Alasan Perlambatan: {{ $doc->delay_reason }}</span>
                            <span class="text-gista-600 font-bold">Review dan aksi</span>
                        </div>
                    @endif
                </div>
            </a>
        @empty
            <div class="app-panel p-12 text-center text-slate-500">
                <x-icon name="inbox" class="w-12 h-12 mx-auto text-slate-300 mb-2" />
                <p class="text-sm font-semibold">Tidak ada permohonan persetujuan yang menunggu.</p>
                <p class="text-xs text-slate-500 mt-1">Semua dokumen tagihan pembayaran telah diproses.</p>
            </div>
        @endforelse
    </div>
</div>