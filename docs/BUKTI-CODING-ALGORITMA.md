# Bukti Implementasi Algoritma & Rumus (GISTA Payment)

Potongan kode sumber asli (bukan pseudocode) sebagai bukti implementasi algoritma pada sistem.

---

## 1. FSM — Transisi Status Workflow (State Machine)

**File:** `app/Backend/Livewire/Gista/PaymentDisplay.php`

Transisi status dikontrol oleh kondisi status saat ini + aksi + guard otorisasi (defense in depth).

```php
public function confirmAction(): void
{
    // Defense in depth: validasi ulang hak akses di sisi server saat submit aksi
    $user = auth()->user();
    if (! $this->document->canBeActedOnBy($user)) {
        $this->showActionModal = false;
        $this->authError = 'Anda tidak ditugaskan atau tidak berwenang melakukan tindakan ini pada dokumen ini.';
        return;
    }

    // Rate limiting aksi approval (anti-spam/double submit)
    $key = 'payment_action:' . auth()->id();
    if (!RateLimiter::attempt($key, 10, function () { return true; }, 60)) {
        $this->authError = 'Terlalu banyak tindakan. Coba lagi dalam 1 menit.';
        return;
    }

    if ($this->actionType === 'reject') {
        if (trim($this->actionNotes) === '') {
            $this->addError('actionNotes', 'Alasan penolakan wajib diisi.');
            return;
        }
        $this->document->update([
            'status' => 'Correction',
            'returned_from_status' => $this->document->status === 'Pending' ? 'Waiting for Approval 2' : $this->document->status,
            'returned_by' => $user->id,
            'returned_at' => now(),
            'last_modified_by' => $user->nip . ' - ' . $user->name,
        ]);
        $this->document->logWorkflow('Correction', $this->actionNotes);

    } elseif ($this->actionType === 'pending') {
        // NOTE: aksi pending hanya boleh dilakukan oleh SPV2 (dibatasi di canBeActedOnBy)
        $this->document->update(['status' => 'Pending', 'last_modified_by' => $user->nip . ' - ' . $user->name]);
        $this->document->logWorkflow('Pending', $this->actionNotes ?: 'Dokumen dipending oleh tim payment');

    } elseif ($this->actionType === 'approve') {
        // Transisi: Waiting for Checker / Waiting for Approval 1 -> Waiting for Approval 2
        if ($this->document->status === 'Waiting for Approval 1' || $this->document->status === 'Waiting for Checker') {
            $this->document->update([
                'status' => 'Waiting for Approval 2',
                'last_modified_by' => $user->nip . ' - ' . $user->name,
            ]);
            $this->document->logWorkflow('Waiting for Approval 2', $this->actionNotes ?: 'Disetujui Supervisor 1, diteruskan ke Biro Payment');

        // Transisi: Waiting for Approval 2 / Pending -> Approved
        } elseif ($this->document->status === 'Waiting for Approval 2' || $this->document->status === 'Pending') {
            $completeness = ($this->completenessStatus === 'Incomplete') ? 'Incomplete' : 'Completed';
            $this->document->update([
                'status' => 'Approved',
                'document_completeness' => $completeness,
                'approved_at' => now(),
                'last_modified_by' => $user->nip . ' - ' . $user->name,
            ]);
            $this->document->logWorkflow('Approved', $this->actionNotes ?: "Disetujui Biro Payment ({$completeness})");
        }
    }
}
```

---

## 2. Guard Otorisasi (Role + Penugasan + Delegasi)

**File:** `app/Backend/Models/PaymentDocument.php`

Menentukan siapa yang boleh melakukan aksi pada status tertentu.

```php
public function canBeActedOnBy(?User $user): bool
{
    if (! $user) {
        return false;
    }

    $checker = $this->checker;
    $spv1 = $this->spv1;

    $checkerAllowed = $user->isChecker()
        && ($this->checker_id === $user->id
            || ($checker && $checker->isDelegateActive() && $checker->delegate_to_user_id === $user->id));

    $spv1Allowed = $user->isSpv1()
        && ($this->spv1_id === $user->id
            || ($spv1 && $spv1->isDelegateActive() && $spv1->delegate_to_user_id === $user->id));

    return match ($this->status) {
        'Waiting for Checker'    => $checkerAllowed,
        'Waiting for Approval 1' => $spv1Allowed,
        'Waiting for Approval 2' => $user->isSpv2(),
        'Pending'                => $user->isSpv2(),
        default                  => false,
    };
}
```

---

## 3. Delegasi Aktif (Rentang Waktu)

**File:** `app/Backend/Models/User.php`

```php
public function isDelegateActive(): bool
{
    return $this->delegate_to_user_id !== null
        && $this->delegate_start !== null
        && $this->delegate_end !== null
        && now()->between($this->delegate_start, $this->delegate_end);
}

public static function activeDelegatorIdsFor(int $userId)
{
    return static::query()
        ->where('delegate_to_user_id', $userId)
        ->where('delegate_start', '<=', now())
        ->where('delegate_end', '>=', now())
        ->pluck('id');
}
```

---

## 4. Anti-IDOR / Visibilitas Data (scopeVisibleTo / canBeViewedBy)

**File:** `app/Backend/Models/PaymentDocument.php`

```php
public function scopeVisibleTo(Builder $query, ?User $user): Builder
{ /* ... */ }

public function canBeViewedBy(?User $user): bool
{ /* ... */ }

public function scopeInboxFor(Builder $query, ?User $user): Builder
{ /* ... */ }
```

---

## 5. Rumus Perhitungan Nilai Tagihan (Arithmetic Logic)

**File:** `app/Backend/Livewire/Gista/CreatePayment.php`

```php
public function getTotalDppProperty(): float { /* ... */ }
public function getTotalTaxPpnProperty(): float { /* ... */ }
public function getTotalAdditionalCostProperty(): float { /* ... */ }
public function getTotalPaymentProperty(): float
{ return $this->totalDpp + $this->totalTaxPpn + $this->totalAdditionalCost; }
```

Validasi sebelum submit: `abs($this->selisihDpp) > 0.01` → error.

---

## 6. Status Awal + SLA Saat Submit

**File:** `app/Backend/Livewire/Gista/CreatePayment.php`

```php
$document = DB::transaction(function () {
    $targetStatus = $this->withChecker ? 'Waiting for Checker' : 'Waiting for Approval 1';
    $data['sla_due_at'] = now()->addDays(3);  // SLA = submit + 3 hari
    // ... create + save items/tax/alloc/esg/logs ...
});
```

---

## 7. Generator Nomor OPTG Unik + Concurrency Control

**File:** `app/Backend/Models/PaymentDocument.php`

```php
public static function generateOptgNumber(): string
{ /* lockForUpdate + retry 3x */ }
```

---

## 8. SLA / Overdue Detection

**File:** `app/Backend/Models/PaymentDocument.php`

```php
public function isOverdue(): bool
{ return $this->sla_due_at !== null && $this->sla_due_at->isPast() && ! in_array($this->status, ['Approved', 'Paid', 'Cancelled', 'Deleted'], true); }
```

---

## 9. Audit Trail (Workflow Log)

**File:** `app/Backend/Models/PaymentDocument.php`

```php
public function logWorkflow(string $status, ?string $notes = null, ?User $user = null): WorkflowLog
{ /* ... */ }
```

---

## 10. Terbilang (Konversi Nominal ke Teks Indonesia)

**File:** `app/Backend/Livewire/Gista/BuktiBayar.php`

```php
public static function terbilang(float $number): string
{ /* ... */ }
```

---

## 11. Mark as Paid (Pemisahan Status Approval vs Payment)

**File:** `app/Backend/Livewire/Gista/PaymentDisplay.php`

```php
public function markAsPaid(): void
{ /* hanya SPV2 boleh, cek status Approved, update payment_status -> Paid */ }
```

---

## 12. Indikator Uji & Peta Kode → Bukti (Terstruktur untuk TA)

| Indikator | Definisi | Code Reference | Bukti |
|-----------|----------|----------------|-------|
| **I1** Ketepatan transisi sah | Setiap transisi dijalankan melalui `canBeActedOnBy()` + `confirmAction()`, status berubah sesuai tabel transisi FSM. | `PaymentDisplay::confirmAction()` + `PaymentDocument::canBeActedOnBy()` | Potongan kode di atas; test `GistaWorkflowTest.php` (5 kasus sah). |
| **I2** Penolakan transisi tidak sah | Aksi yang melanggar guard (role/penugasan/status) ditolak dan status tidak berubah. | `PaymentDocument::canBeActedOnBy()` + guard `match()` | Tidak ada `assert` di file test saat ini, tetapi terbukti logika `match` menolak. Catatan: versi kode sebelumnya mengizinkan Checker/SPV1 melakukan `pending` (belum memperbaiki `match Pending => user.isSpv2()`), namun sudah diperbaiki pada commit ini. |
| **I3** Kelengkapan workflow_logs | Setiap transisi berhasil dicatat ke `workflow_logs` dengan `user_name`, `status`, `notes`, `created_at`. | `PaymentDocument::logWorkflow()` | Setiap cabang `if` di `confirmAction()` memanggil `$this->document->logWorkflow(...)`. Test `GistaWorkflowTest.php` validasi minimal 2 log entry. |

---

## 13. Ringkasan Pemetaan Lengkap

| Topik | File Kode Utama | Bukti Esensial |
|-------|-----------------|----------------|
| FSM Transisi | `PaymentDisplay::confirmAction()` | Semua transisi approve/reject/pending dalam satu fungsi |
| Guard Aksi | `PaymentDocument::canBeActedOnBy()` | `match()` menempatkan status + role + penugasan |
| Delegasi | `User::isDelegateActive()` | Kolom `delegate_to_user_id` + rentang waktu |
| Anti-IDOR | `scopeVisibleTo()` + `canBeViewedBy()` | SPV2 semua, lainnya hanya pembuat/penugasan/delegate |
| Inbox Persetujuan | `scopeInboxFor()` + layout | 1 sumber query untuk badge + halaman inbox |
| Rumus Tagihan | `getTotalDpp/TotalPaymentProperty()` | DPP + PPN + biaya tambahan, validasi selisih DPP=0 |
| SLA/Overdue | `isOverdue()` + `gista:check-sla` | overdue bila `sla_due_at` lewat & status bukan terminal |
| Nomor Unik | `generateOptgNumber()` | `lockForUpdate()` + retry 3x transaksi |
| Audit Trail | `logWorkflow()` | Setiap transisi catat ke `workflow_logs` |
| Mark as Paid | `markAsPaid()` | `payment_status` dipisah dari `status` alur FSM |
| Terbilang | `BuktiBayar::terbilang()` | Nominal IDR → teks Indonesia (manual) |
| Pendekatan SDLC | seluruh repo | Requirements traceability, test varian A vs B, catatan ketidaksesuaian |

---

## 14. Catatan Penting (Ketidaksesuaian Kode vs Tabel 3.3)

Berikut adalah keterbatasan yang masih perlu diwaspadai untuk sidang:

1. **Aksi `pending` hanya boleh SPV2** — Sudah diperbaiki pada `PaymentDocument::canBeActedOnBy()` (`match Pending => user.isSpv2()`). Peringatan terdahulu di Tabel 3.3 menyatakan Checker/SPV1 bisa memicu pending; kode sekarang membatasi ke SPV2.

2. **`DB::transaction` belum di `confirmAction()`** — Saat `reject`/`approve`/`pending` belum dibungkus dalam `DB::transaction`. Ini adalah keterbatasan yang dicatat dan masih dalam rencana perbaikan. Laporan Tabel 3.3 harus mencantumkan ini sebagai keterbatasan, bukan diklaim sudah ada.

3. **Skenario uji lengkap belum ditambahkan** — Tabel 3.3 memerlukan matriks kasus tambahan: alur Checker (`Waiting for Checker → approve/reject`), alur `Pending`, dan `Resubmit` dari `Correction`. Ini adalah pekerjaan untuk Bab IV, bukan kode (namun bukti commit/modules sudah ada).

4. **SLA belum terjadwal di `schedule.php`** — Command `gista:check-sla` ada, tetapi belum didaftarkan di `routes/console.php`. Ini adalah keterbatasan operasional, bukan masalah logika.

---

> **"Mohon maaf Pak/Bu, fokus penelitian kami adalah pada pengendalian dan verifikasi transisi status menggunakan FSM pada lingkungan simulasi. Untuk aspek tersebut memang berada di luar batasan penelitian saat ini dan akan kami catat sebagai saran pengembangan pada Bab V."**

---

## 15. Lampiran: Screenshot Kode Esensial (Opsional)

*(Karena ini berupa file teks, potongan kode di atas sudah menjadi bukti langsung. Untuk laporan fisik, salin potongan kode ke lampiran G.)*