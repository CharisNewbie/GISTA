<div class="app-page space-y-5">
    <header class="app-toolbar flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-800">List pembayaran tagihan</h2>
            <p class="mt-1 text-sm text-slate-500">Kelola dan monitor pengajuan pembayaran eksternal pengadaan barang & jasa</p>
        </div>
        @if(auth()->user()?->isOperator())
            <a href="{{ route('payment.select-type') }}" class="app-button inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat pembayaran tagihan
            </a>
        @endif
    </header>

    <section class="app-panel space-y-4 p-4" aria-label="Pencarian dan filter pembayaran">
        <div class="flex flex-col gap-3 md:flex-row">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari No. Pembayaran Tagihan, Keterangan Pembayaran, dan lainnya" class="app-input w-full pl-9">
            </div>
            <button wire:click="$toggle('showAdvancedSearch')" class="app-button app-button--quiet inline-flex items-center justify-center gap-2">
                <span>Advanced search</span>
                <svg class="w-4 h-4 {{ $showAdvancedSearch ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
        </div>

        @if($showAdvancedSearch)
            <div class="grid grid-cols-1 gap-3 border-t border-gista-100 pt-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">No. pembayaran tagihan</label>
                    <input wire:model.live="advOptg" type="text" placeholder="Cari No. Pembayaran Tagihan" class="app-input w-full">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Keterangan pembayaran</label>
                    <input wire:model.live="advKeterangan" type="text" placeholder="Cari Keterangan" class="app-input w-full">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Vendor</label>
                    <input wire:model.live="advVendor" type="text" placeholder="Cari Vendor" class="app-input w-full">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">No. dokumen referensi</label>
                    <input wire:model.live="advPo" type="text" placeholder="Cari No. Referensi" class="app-input w-full">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Berlaku dari</label>
                    <input wire:model.live="advStartDate" type="date" class="app-input w-full">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Berlaku sampai</label>
                    <input wire:model.live="advEndDate" type="date" class="app-input w-full">
                </div>
                <div class="flex justify-end gap-2 pt-1 md:col-span-3">
                    <button wire:click="resetAdvancedSearch" class="app-button app-button--quiet">Reset</button>
                    <button wire:click="$refresh" class="app-button">Terapkan filter</button>
                </div>
            </div>
        @endif

        <div class="app-tabs flex gap-1 overflow-x-auto border-t border-gista-100 pt-3">
            @php
                $tabs = [
                    'All' => 'All',
                    'Draft' => 'Draft',
                    'Waiting for Approval 1' => 'Waiting for Approval 1',
                    'Waiting for Approval 2' => 'Waiting for Approval 2',
                    'Approved' => 'Approved',
                    'Correction' => 'Correction',
                    'Pending' => 'Pending',
                    'Paid' => 'Paid'
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <button wire:click="setStatusFilter('{{ $key }}')" class="whitespace-nowrap {{ $statusFilter === $key ? 'is-active' : '' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </section>

    <section class="app-panel overflow-hidden" aria-label="Daftar pembayaran tagihan">
        <div class="overflow-x-auto">
            <table class="app-table w-full text-left">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No.</th>
                        <th>No. pembayaran tagihan</th>
                        <th>Keterangan pembayaran</th>
                        <th>Tanggal dokumen</th>
                        <th>No. dokumen referensi</th>
                        <th>Vendor</th>
                        <th class="text-right">Nilai total (DPP+PPN)</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-60" class="divide-y divide-gista-100">
                    @forelse($documents as $index => $doc)
                        <tr>
                            <td class="text-center text-slate-500">{{ $documents->firstItem() + $index }}</td>
                            <td class="font-mono font-semibold"><a href="{{ route('payment.show', $doc->id) }}" class="text-gista-700 hover:underline">{{ $doc->optg_number }}</a></td>
                            <td class="max-w-xs truncate" title="{{ $doc->description }}">{{ $doc->description ?? '-' }}</td>
                            <td class="text-slate-500">{{ $doc->created_at->format('d/m/Y') }}</td>
                            <td class="font-mono text-slate-600">{{ $doc->po_number }}</td>
                            <td class="font-medium text-slate-800">{{ $doc->vendor_name }}</td>
                            <td class="text-right font-mono font-semibold text-slate-800">IDR {{ number_format($doc->total_payment, 2, ',', '.') }}</td>
                            <td class="text-center">
                                @php
                                    $isPaid = $doc->payment_status === 'Paid';
                                    $badgeClass = match($doc->status) {
                                        'Draft' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        'Waiting for Approval 1', 'Waiting for Approval 2', 'Waiting for Checker' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'Approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Correction' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'Pending' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                                        default => 'bg-gista-50 text-gista-700 border-gista-200'
                                    };
                                    if ($isPaid) {
                                        $badgeClass = 'bg-emerald-600 text-white border-transparent';
                                    }
                                @endphp
                                <span class="inline-flex items-center whitespace-nowrap rounded-full border px-2 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    @if($isPaid)
                                        <x-icon name="check-circle" class="mr-1 h-3 w-3" />
                                    @elseif($doc->status === 'Correction')
                                        <x-icon name="alert" class="mr-1 h-3 w-3" />
                                    @elseif($doc->status === 'Pending')
                                        <x-icon name="clock" class="mr-1 h-3 w-3" />
                                    @elseif($doc->status === 'Approved')
                                        <x-icon name="check-circle" class="mr-1 h-3 w-3" />
                                    @endif
                                    {{ $isPaid ? 'Paid' : $doc->status }}
                                </span>
                                @if($doc->isOverdue())
                                    <span class="ml-1 inline-flex items-center rounded-full border border-rose-200 bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700" title="Melewati SLA">Overdue</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-12 text-center text-slate-500">Tidak ada data pembayaran tagihan ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($documents->hasPages())
            <div class="border-t border-gista-100 p-4">{{ $documents->links('vendor.pagination.tailwind') }}</div>
        @endif
    </section>
</div>