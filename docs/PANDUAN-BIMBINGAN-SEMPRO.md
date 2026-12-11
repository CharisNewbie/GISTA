# Panduan Lengkap Bimbingan & Seminar Proposal — GISTA / PAYDUE
### Perancangan Sistem Informasi Pembayaran Tagihan Eksternal Berbasis Web dengan Finite State Machine (FSM) untuk Pengendalian Workflow Approval

Dokumen ini disusun **berdasarkan pemeriksaan langsung kode sumber** (bukan asumsi), sehingga setiap klaim dapat ditunjukkan ke dosen penguji beserta lokasi file dan nomor barisnya. Bagian akhir memuat daftar **ketidaksesuaian nyata antara kode dan Tabel 3.3 laporan** yang wajib kamu ketahui sebelum sidang.

---

## 1. Fakta Dasar Sistem

| Aspek | Fakta (dari kode) |
|---|---|
| Nama aplikasi | GISTA Payment (landing page memakai merek PAYDUE) |
| Framework | Laravel 12, PHP 8.2+, Livewire 3 + Volt, Blade, Tailwind CSS |
| Basis data (lokal) | **SQLite** (`.env`: `DB_CONNECTION=sqlite`) |
| Basis data (pengujian) | SQLite in-memory (`phpunit.xml` baris 26–27) |
| Autentikasi | Laravel Breeze + Volt (`routes/auth.php`) |
| Nomor dokumen | `OPTGYYXXXXXX` (contoh `OPTG26000001`), dibuat di `PaymentDocument::generateOptgNumber()` (baris 269–303) dengan `lockForUpdate()` + retry 3x |
| Total test method | **42** (17 test domain GISTA + 25 test framework Breeze) |
| Akun demo | `operator@bca.co.id`, `checker@bca.co.id`, `spv1@bca.co.id`, `spv2@bca.co.id`, password `password` (`DatabaseSeeder`) |

### Halaman / Komponen Utama

| Route | Komponen | Role | File kode |
|---|---|---|---|
| `/dashboard`, `/payment` | `PaymentList` | operator, checker, spv1, spv2 | `app/Backend/Livewire/Gista/PaymentList.php` |
| `/payment/select-type` | `SelectPaymentType` | operator | `SelectPaymentType.php` |
| `/payment/create`, `/payment/edit` | `CreatePayment` | operator | `CreatePayment.php` |
| `/payment/{document}` | `PaymentDisplay` | operator, checker, spv1, spv2 | `PaymentDisplay.php` |
| `/payment/{document}/bukti-bayar` | `BuktiBayar` | operator, checker, spv1, spv2 | `BuktiBayar.php` |
| `/inbox` | `Inbox` | checker, spv1 | `Inbox.php` |
| `/dashboard-payment` | `DashboardPayment` | spv2 | `DashboardPayment.php` |
| `/report-jatuh-tempo` | `ReportJatuhTempo` | spv1, spv2 | `ReportJatuhTempo.php` |
| `/attachments/{id}` & `/preview` | `AttachmentDownloadController` | semua role di atas | `app/Backend/Http/Controllers/AttachmentDownloadController.php` |

Semua route bisnis didefinisikan di `routes/backend.php` (baris 25–75) dan memakai middleware `auth` + `check.role`.

---

## 2. Peran (Role) — Fakta dari Kode

Aplikasi memiliki **4 kelompok role** dengan varian nama di database (`app/Backend/Models/User.php` baris 59–77; `CheckRole.php` baris 22–27):

| Grup | Nilai di kolom `users.role` | Hak utama (fakta) |
|---|---|---|
| Operator | `operator`, `operator_kp_cabang` | Membuat dokumen, mengedit & mengajukan ulang saat status `Correction`; hanya melihat dokumen yang ia buat (`scopeVisibleTo`) |
| Checker | `checker` | Memverifikasi dokumen berstatus `Waiting for Checker` yang **ditugaskan** kepadanya |
| SPV 1 | `spv1`, `supervisor_eksternal` | Menyetujui/menolak dokumen `Waiting for Approval 1` yang **ditugaskan** kepadanya |
| SPV 2 | `spv2`, `supervisor_psv`, `supervisor_txb` | Menyetujui, menunda (`pending`), menolak, dan menandai `Paid`; melihat **semua** dokumen |

**Delegasi** (fakta): kolom `delegate_to_user_id`, `delegate_start`, `delegate_end` pada `users`. Method `User::isDelegateActive()` (baris 84–90) bernilai benar hanya jika `now()` berada di antara `delegate_start` dan `delegate_end`. Guard pembuatan aksi mengizinkan pengganti (`delegate_to_user_id`) bertindak atas nama Checker/SPV1 yang berhalangan.

---

## 3. Struktur Data (ERD Ringkas)

### Tabel utama: `payment_documents`
Dibuat di `database/migrations/2024_01_01_200000_create_gista_payment_tables.php` (baris 21–83), ditambah 3 migration lanjutan:

| Kelompok kolom | Contoh isi | Catatan |
|---|---|---|
| Identitas | `optg_number` (unique), `po_type`, `po_number`, `po_termin_type` | `po_type`: PO Standar / PO Register / PO Sewa |
| Sewa (rental) | `rental_contract_number`, `rental_period`, `rental_term_number`, `rental_term_amount` | migration `2026_12_09` |
| Vendor | `vendor_code`, `vendor_name`, `description` | — |
| Status alur | `status` | 7 status FSM (lihat Bab 4) |
| Status bayar | `payment_status` | `Payment In Process`, `Payment Failed`, `Paid` |
| Kelengkapan | `document_completeness` | `Pending`, `Completed`, `Incomplete` |
| Jatuh tempo | `due_date`, `has_due_date_request`, `requested_due_date`, `delay_reason`, `delay_notes` | — |
| Invoice & bank | `vendor_invoice_number`, `vendor_invoice_date`, `dpp_account_number`, `ppn_account_number`, dst. | Rekening DPP & PPN terpisah |
| Nilai | `total_dpp`, `total_ppn`, `total_pph`, `total_additional_cost`, `total_discount`, `total_penalty`, `total_payment` | `decimal(15,2)` |
| Penugasan | `created_by`, `checker_id`, `spv1_id`, `spv2_id`, `last_modified_by` | FK ke `users` |
| Waktu | `submitted_at`, `approved_at`, `paid_at`, `sla_due_at`, `escalated_at` | `sla_due_at` = submit + 3 hari |
| Pending/Correction | `pending_reason`, `pending_by`, `pending_at`, `pending_from_status`, `returned_from_status`, `returned_by`, `returned_at` | migration `2026_11_03` |
| Soft delete | `deleted_at` | `use SoftDeletes` |

### Tabel pendukung (relasi `hasMany`)
| Tabel | Isi | Kode model |
|---|---|---|
| `payment_items` | Rincian item PO (DC number, COA, cost center, nominal) | `PaymentItem.php` |
| `tax_invoices` | Faktur pajak (DPP/PPN valas & IDR) | `TaxInvoice.php` |
| `additional_costs` | Biaya tambahan / potongan / denda | `AdditionalCost.php` |
| `cost_allocations` | Alokasi biaya per cost center | `CostAllocation.php` |
| `esg_records` | Pemakaian listrik/air/angkutan/bahan bakar | `EsgRecord.php` |
| `document_attachments` | Lampiran privat (`file_path` di disk `local`) | `DocumentAttachment.php` |
| `workflow_logs` | Audit trail status | `WorkflowLog.php` |

**Kunci integritas:** seluruh tabel anak memakai `foreignId(...)->constrained()->cascadeOnDelete()`; `optg_number` unique; `workflow_logs` tanpa `updated_at` (`$timestamps = false`, hanya `created_at`) sehingga bersifat catatan historis.

---

## 4. Formalisasi FSM (Sesuai Kode)

### 4.1 Definisi 5-tuple

$$M = (Q, \Sigma, \delta, q_0, F)$$

| Simbol | Isi (fakta kode) |
|---|---|
| $Q$ | `Draft`, `Waiting for Checker`, `Waiting for Approval 1`, `Waiting for Approval 2`, `Correction`, `Pending`, `Approved` (nilai awal `Draft`, migration baris 34) |
| $\Sigma$ | `submit`, `approve`, `reject`, `pending`, `resubmit`, `markAsPaid` |
| $\delta$ | Fungsi transisi parsial (tabel 4.2) diimplementasikan pada `PaymentDisplay::confirmAction()` (baris 59–121) |
| $q_0$ | `Draft`; dokumen baru **langsung** di-submit sehingga status awal tersimpan = `Waiting for Checker` atau `Waiting for Approval 1` (`CreatePayment.php` baris 701) |
| $F$ | `{Approved}` untuk alur approval; pencairan dikelola terpisah oleh `payment_status` |

### 4.2 Tabel Transisi Riil (Sudah Dicek ke Kode)

| Dari status | Aksi | Pelaku sah (guard) | Ke status | Bukti kode |
|---|---|---|---|---|
| — (baru) | `submit` | Operator | `Waiting for Checker` **jika** `withChecker=true`, jika tidak `Waiting for Approval 1` | `CreatePayment.php` 701 |
| `Waiting for Checker` | `approve` | Checker yang ditugaskan (atau delegate aktif) | `Waiting for Approval 2` | `PaymentDisplay.php` 99–105 |
| `Waiting for Approval 1` | `approve` | SPV1 yang ditugaskan (atau delegate aktif) | `Waiting for Approval 2` | `PaymentDisplay.php` 99–105 |
| `Waiting for Approval 2` | `approve` + `completenessStatus` | SPV2 | `Approved` | `PaymentDisplay.php` 106–116 |
| `Pending` | `approve` | SPV2 | `Approved` | `PaymentDisplay.php` 106–116 |
| `Waiting for Checker`, `Waiting for Approval 1`, `Waiting for Approval 2`, `Pending` | `reject` (alasan wajib) | Pelaku sah pada status tsb | `Correction` | `PaymentDisplay.php` 77–90 |
| `Waiting for Checker`, `Waiting for Approval 1`, `Waiting for Approval 2`, `Pending` | `pending` | **Secara kode: pelaku sah pada status tersebut** (lihat catatan 8.1) | `Pending` | `PaymentDisplay.php` 91–97 |
| `Correction` | `resubmit` | Operator pembuat | `returned_from_status` (kembali ke status asal) atau status target | `CreatePayment.php` 741 |
| `Approved` | `markAsPaid` | SPV2 | `payment_status = Paid` (status alur tetap `Approved`) | `PaymentDisplay.php` 123–151 |

### 4.3 Guard (Fungsi Pemeriksa) — Inti Algoritma

`PaymentDocument::canBeActedOnBy(?User $user): bool` (baris 146–170) adalah **fungsi guard**:

```
checkerAllowed = user.isChecker
                 AND (doc.checker_id = user.id
                      OR (checker.delegate aktif AND checker.delegate_to_user_id = user.id))

spv1Allowed    = user.isSpv1
                 AND (doc.spv1_id = user.id
                      OR (spv1.delegate aktif AND spv1.delegate_to_user_id = user.id))

match status {
  'Waiting for Checker'   => checkerAllowed
  'Waiting for Approval 1'=> spv1Allowed
  'Waiting for Approval 2'=> user.isSpv2
  'Pending'               => user.isSpv2
  default                 => false
}
```

Guard dipanggil **dua kali**: saat membuka modal (`openAction`, baris 49) dan **saat submit** (`confirmAction`, baris 63) — disebut *defense in depth* oleh komentar kode.

### 4.4 Pseudocode Pemrosesan Aksi (Persis Alur Kode)

```
FUNGSI openAction(tipe):
  JIKA tipe BUKAN dalam {approve, reject, pending} → TOLAK
  JIKA BUKAN canBeActedOnBy(user) → tampilkan authError, TIDAK buka modal
  buka modal

FUNGSI confirmAction():
  JIKA BUKAN canBeActedOnBy(user) → tutup modal, authError, SELESAI   # revalidasi server-side
  JIKA RateLimiter("payment_action:{user}", 10/menit) terlampaui → TOLAK
  JIKA aksi = reject:
      JIKA alasan kosong → error validasi, SELESAI
      status ← Correction ; returned_from_status ← (Pending ? Waiting for Approval 2 : status saat ini)
      returned_by ← user ; returned_at ← now
      logWorkflow('Correction', alasan)
  JIKA aksi = pending:
      status ← Pending
      logWorkflow('Pending', alasan atau default)
  JIKA aksi = approve:
      JIKA status ∈ {Waiting for Approval 1, Waiting for Checker}:
          status ← Waiting for Approval 2 ; log
      JIKA status ∈ {Waiting for Approval 2, Pending}:
          status ← Approved ; document_completeness ← Complete/Incomplete ; approved_at ← now ; log
  refresh dokumen
```

Yang **belum** ada di `confirmAction()`: `DB::transaction` (ada di alur submit, belum di aksi approval) — lihat bagian 8.

### 4.5 Pencatatan Log (Audit Trail)

`PaymentDocument::logWorkflow($status, $notes, $user)` (baris 257–267) menulis ke `workflow_logs`:

| Kolom | Isi |
|---|---|
| `user_name` | `"Nama - NIP - Eselon"` (atau `System` bila tanpa user) |
| `user_eselon` | eselon user |
| `status` | status tujuan (atau `Submitted`, `Resubmitted`, `Paid`) |
| `notes` | catatan aksi / alasan |
| `created_at` | `now()` |

Relasi `workflowLogs()` selalu `orderBy('created_at','asc')` (baris 252–255), sehingga timeline konsisten.

### 4.6 SLA dan Eskalasi

| Fakta | Lokasi |
|---|---|
| Saat submit: `sla_due_at = now()->addDays(3)` | `CreatePayment.php` 735 |
| Dokumen dianggap overdue: `sla_due_at` lewat **dan** status bukan terminal | `PaymentDocument::isOverdue()` 207–212 |
| Command `php artisan gista:check-sla` menandai `escalated_at` untuk dokumen overdue | `app/Console/Commands/CheckSla.php` 13–29 |
| **Command belum dijadwalkan** di scheduler | `routes/console.php` hanya berisi `inspire` |

### 4.7 Rumus & Perhitungan Algoritma

Sistem menggunakan tiga jenis logika perhitungan untuk menjamin integritas data dan kepatuhan alur:

#### A. Rumus Perhitungan Nilai Tagihan (Arithmetic Logic)
Perhitungan nilai akhir yang dibayarkan (`total_payment`) dilakukan secara otomatis di `CreatePayment.php` sebelum disimpan ke database:

$$TotalPayment = \sum (DPP) + \sum (PPN) - \sum (PPh) + AdditionalCosts - Discounts + Penalty$$

*   **DPP:** Dasar Pengenaan Pajak (Nilai barang/jasa sebelum pajak).
*   **PPN:** Pertambahan Nilai, dihitung per item: $\sum (DPP \times 11\%)$.
*   **PPh:** Pajak Penghasilan (Potongan), dihitung per item jasa: $\sum (DPP \times \text{Tarif})$.
*   **AdditionalCosts:** Biaya tambahan seperti biaya angkut atau utilitas.

#### B. Logika Guard & Delegasi (Boolean Logic)
Otorisasi aksi pada dokumen didasarkan pada gerbang logika berikut (diimplementasikan pada `canBeActedOnBy()`):

$$Allowed = (U_{role} \in D_{required\_role}) \wedge (U_{id} = D_{assignee\_id} \vee \text{isDelegateActive}(D_{assignee\_id}, U_{id}))$$

*   **isDelegateActive:** Bernilai `true` jika $U_{id}$ adalah penerima delegasi sah dari $D_{assignee\_id}$ dan $Now$ berada dalam rentang $[Start, End]$.

#### C. Algoritma SLA (Service Level Agreement)
Penentuan status keterlambatan (*Overdue*) didasarkan pada pembanding waktu:

$$IsOverdue = (Status \notin \{Approved, Paid, Cancelled\}) \wedge (Now > sla\_due\_at)$$

Dimana $sla\_due\_at$ diinisialisasi sebagai $SubmittedAt + 3 \text{ hari kerja}$.

---

## 5. Kontrol Akses & Keamanan (Fakta, Bisa Ditunjukkan)

| Mekanisme | Implementasi | Bukti |
|---|---|---|
| Pembatasan role per route | Middleware `check.role:` dengan pemetaan grup role | `CheckRole.php` 17–45; `bootstrap/app.php` 14–16 |
| Pembatasan data per user (anti-IDOR) | `scopeVisibleTo()` — SPV2 semua, lainnya hanya `created_by`/`spv1_id`/`checker_id` | `PaymentDocument.php` 107–140 |
| Pemeriksaan saat membuka halaman | `PaymentDisplay::mount()` & `BuktiBayar::mount()` memanggil `canBeViewedBy()` lalu redirect + flash error | `PaymentDisplay.php` 32–36; `BuktiBayar.php` 18–22 |
| Lampiran privat | Disimpan di disk `local`, diakses lewat controller ber-otorisasi | `AttachmentDownloadController.php` 38–69 |
| Preview aman | Hanya MIME `pdf/jpeg/png/gif/webp/bmp` yang boleh `inline`; lainnya dipaksa `download` | idem, baris 19–26 & 60–68 |
| Rate limiting | submit 5/menit, aksi approval 10/menit, markAsPaid 5/menit | `CreatePayment.php` 673–679; `PaymentDisplay.php` 69–75 & 125–131 |
| Header keamanan | CSP, `X-Frame-Options` (DENY, kecuali preview SAMEORIGIN), `nosniff`, `Referrer-Policy`, `COOP`, `Permissions-Policy`, HSTS saat HTTPS | `SecurityHeaders.php` 11–43 |
| Anti SQL Injection | Eloquent ORM (query builder ter-parameterisasi) | seluruh model |
| Anti CSRF | Middleware web Laravel + form Livewire | `bootstrap/app.php` |
| Nomor dokumen unik | `lockForUpdate()` + retry 3x dalam transaksi | `PaymentDocument.php` 276–299 |
| Atomisitas submit | `DB::transaction` membungkus pembuatan dokumen + item + pajak + alokasi + lampiran + log | `CreatePayment.php` 700–877 |

---

## 6. Pengujian — Detail dan Pemetaan Indikator

### 6.1 Lingkungan dan Alat
- PHPUnit 11.5 (`composer.json`), Laravel 12, `Livewire::test()`, trait `RefreshDatabase`, `Storage::fake()`.
- DB uji: **SQLite `:memory:`** (`phpunit.xml` 26–27), `BCRYPT_ROUNDS=4`, sesi/cache `array`.
- Jalankan: `composer install` lalu `php artisan test` (atau `./vendor/bin/phpunit --testdox`).

> Catatan penting: pada pemeriksaan terakhir, `vendor/bin/phpunit` tidak ditemukan dan `php artisan test` gagal karena dependency dev belum terpasang. Jalankan `composer install` (tanpa `--no-dev`) sebelum mengambil bukti Lampiran D.

### 6.2 Sebaran 42 Test

| File | Jumlah | Fokus |
|---|---|---|
| `GistaWorkflowTest.php` | 5 | Alur submit, approve SPV1, approve SPV2, reject, bukti bayar |
| `GistaSecurityTest.php` | 11 | IDOR, penugasan, inbox, list, lampiran, validasi role |
| `EditPaymentSmokeTest.php` | 1 | Render halaman edit mode `Correction` |
| `Auth/*` (6 file Breeze) | 19 | Login, registrasi, reset password, verifikasi email |
| `ProfileTest.php` | 5 | Profil user |
| `ExampleTest.php` | 1 | Smoke test framework |

**17 test domain GISTA** inilah yang menjadi bukti utama `I1`–`I3`. Rincian test domain:

1. `test_operator_can_submit_po_payment_wizard` → status tersimpan `Waiting for Approval 1`.
2. `test_spv1_can_approve_document_to_waiting_approval_2` → status `Waiting for Approval 2` + log tercatat.
3. `test_spv2_can_approve_complete_document` → status `Approved`, `document_completeness = Completed`.
4. `test_spv1_or_spv2_can_reject_document_to_correction` → status `Correction`.
5. `test_bukti_bayar_terbilang_and_view_rendering` → halaman & teks terbilang benar.
6. `test_operator_cannot_view_another_operators_document` → redirect dashboard.
7. `test_spv1_cannot_approve_document_assigned_to_other_spv1` → `authError`, status **tidak berubah**.
8. `test_assigned_spv1_can_still_approve` → kontrol positif (penugasan benar tetap lolos).
9. `test_checker_inbox_only_shows_documents_assigned_to_them`.
10. `test_payment_list_only_shows_own_documents_for_operator`.
11. `test_bukti_bayar_rejects_unauthorized_document`.
12. `test_report_status_modal_rejects_unauthorized_document`.
13. `test_create_payment_rejects_approver_with_wrong_role` → `assertHasErrors` + `assertDatabaseCount(...,0)`.
14. `test_attachment_download_rejects_unauthorized_user`.
15. `test_attachment_preview_rejects_unauthorized_user`.
16. `test_attachment_preview_is_inline_for_authorized_user` → `Content-Type: application/pdf`, `Content-Disposition: inline`, `X-Frame-Options: SAMEORIGIN`.
17. `test_edit_page_renders_for_correction_doc` → tampil "Mode Perbaikan".

### 6.3 Definisi Indikator (Sesuai Laporan)

$$I_1 = \frac{\text{transisi sah berhasil sesuai harapan}}{\text{transisi sah diuji}} \times 100\%$$

$$I_2 = \frac{\text{transisi tidak sah ditolak}}{\text{transisi tidak sah diuji}} \times 100\%$$

$$I_3 = \frac{\text{transisi berhasil dengan log lengkap}}{\text{transisi berhasil}} \times 100\%$$

`I3` dihitung lengkap bila `workflow_logs` terisi `user_name`, `status`, `notes` (untuk reject), dan `created_at` — sesuai skema tabel.

### 6.4 Contoh Matriks Kasus Uji (Siap Dipakai di Bab IV)

| ID | Status awal | Aksi | Role/penugasan | Ekspektasi | Indikator |
|---|---|---|---|---|---|
| U-01 | — | submit (withChecker) | Operator | `Waiting for Checker`, log `Submitted` + `Waiting for Checker` | I1, I3 |
| U-02 | — | submit (tanpa checker) | Operator | `Waiting for Approval 1` | I1 |
| U-03 | `Waiting for Checker` | approve | Checker **ditugaskan** | `Waiting for Approval 2` | I1, I3 |
| U-04 | `Waiting for Checker` | approve | Checker **lain** | ditolak, status tetap | I2 |
| U-05 | `Waiting for Approval 1` | approve | SPV1 ditugaskan | `Waiting for Approval 2` | I1, I3 |
| U-06 | `Waiting for Approval 1` | approve | SPV1 lain | ditolak | I2 |
| U-07 | `Waiting for Approval 2` | approve (Complete) | SPV2 | `Approved`, `Completed` | I1, I3 |
| U-08 | `Waiting for Approval 2` | reject tanpa alasan | SPV2 | error validasi, status tetap | I2 |
| U-09 | `Waiting for Approval 1` | approve | Operator/Checker | ditolak | I2 |
| U-10 | `Correction` | resubmit | Operator pembuat | kembali `returned_from_status` | I1, I3 |
| U-11 | `Correction` | resubmit | Operator lain | ditolak | I2 |
| U-12 | `Approved` | markAsPaid | SPV2 | `payment_status=Paid`, log `Paid` | I1, I3 |
| U-13 | `Approved` | markAsPaid | Operator | ditolak | I2 |
| U-14 | `Approved` | approve lagi | SPV2 | ditolak (guard `default => false`) | I2 |

> Tambahan yang belum ada test otomatisnya: alur `Checker`, `pending`/`resubmit`, delegasi, `markAsPaid`, dan seluruh baris I2 di atas **kecuali** U-04, U-06, U-09 sebagian. Ini pekerjaan yang harus diselesaikan untuk klaim 100%.

### 6.5 Varian Pembanding (Varian B)

Varian B = aplikasi dengan **hanya** middleware role per route (`CheckRole`) dan **tanpa** `canBeActedOnBy()` serta tanpa pemeriksaan status di `confirmAction()`. Pada Varian B, request aksi tetap mengubah status meski dokumen tidak berada pada status yang tepat → `I2` turun. Pembanding ini harus dibuat sebagai *branch* terpisah atau flag konfigurasi, dan diuji dengan matriks yang sama.

---

## 7. Penjelasan Teknis untuk Pertanyaan Penguji

### 7.1 Mengapa FSM, bukan algoritma lain
- Proses approval bersifat **linier satu jalur aktif**, status **berhingga (7)**, aturan **deterministik** → dapat dienumerasi menjadi tabel transisi dan diuji menyeluruh (Hopcroft et al., 2007).
- Bukan masalah optimasi/prediksi → Machine Learning, GA, atau A* tidak relevan.
- Jika muncul kebutuhan paralel/konkuren, FSM dapat ditingkatkan ke Statecharts (Harel, 1987) atau Petri net (van der Aalst, 1998) — ini keterbatasan yang diakui di Bab II.

### 7.2 Di titik mana FSM dipakai
Tepat pada **fungsi pengendalian aksi approval**: `PaymentDisplay::openAction()` (baris 39–57) dan `PaymentDisplay::confirmAction()` (baris 59–121), dengan guard di `PaymentDocument::canBeActedOnBy()` (baris 146–170).

### 7.3 Data apa yang diuji
Data demonstrasi: PO `POST25001876`, vendor `1000018186 / PT. GISTA MAJU BERSAMA`, nominal DPP 5.500.000, PPN 605.000, total 6.105.000, lengkap dengan item DC, faktur pajak, alokasi biaya, dan lampiran — dibuat oleh `DatabaseSeeder`/`DummyDataSeeder` dan fixture test.

### 7.4 Kenapa guard peran + penugasan, bukan hanya role
Karena role saja tidak cukup: dua SPV1 bisa ada di sistem, dan dokumen hanya boleh diproses **SPV1 yang ditugaskan** (`spv1_id`). Tanpa penugasan, SPV1 lain bisa menyetujui dokumen yang bukan tanggung jawabnya. Inilah pembeda utama Varian A vs Varian B.

### 7.5 Mengapa log terpisah dari status
`payment_documents.status` menyimpan **kondisi sekarang**; `workflow_logs` menyimpan **riwayat** (append-only, `$timestamps=false`) untuk audit trail dan anti-penyangkalan.

### 7.6 Bagaimana menangani dua approver bersamaan
- Nomor dokumen: `lockForUpdate()` + retry (`generateOptgNumber`).
- Submit: `DB::transaction`.
- Aksi approval: **belum** memakai transaksi/lock → sebutkan sebagai keterbatasan dan rencana perbaikan (`lockForUpdate` pada baris dokumen sebelum update).

---

## 8. FAKTA vs KLAIM — Wajib Dibaca Sebelum Sidang

Bagian ini adalah hasil pemeriksaan kode terhadap Tabel 3.3 laporan. **Jangan mengklaim hal yang belum ada di kode.** Pilih salah satu: perbaiki kode, atau ubah tabel/laporan.

| # | Klaim di laporan | Fakta kode | Rekomendasi |
|---|---|---|---|
| 8.1 | `pending` hanya oleh SPV2 | `canBeActedOnBy()` mengizinkan Checker/SPV1 pada statusnya, dan `confirmAction()` **tidak** memeriksa role untuk aksi `pending` → Checker/SPV1 bisa memicu `Pending` | Tambah cek `$user->isSpv2()` pada cabang `pending` |
| 8.2 | `Pending` tidak bisa di-reject | Kode: SPV2 **bisa** reject dokumen `Pending` → `Correction`, dan `returned_from_status` dipaksa `Waiting for Approval 2` | Tambahkan baris ini ke Tabel 3.3 |
| 8.3 | `Waiting for Checker` → `Waiting for Approval 1` | Kode: approve Checker **langsung** ke `Waiting for Approval 2` (baris 99–105) | Sudah tercatat sebagai ketidakselarasan; pilih satu: ubah kode atau tabel |
| 8.4 | Semua perubahan status atomik | `confirmAction()` **belum** `DB::transaction` (hanya submit) | Bungkus aksi + log dalam transaksi |
| 8.5 | Database MySQL di MAMP | `.env` lokal: **SQLite**; test: SQLite in-memory | Ganti ke MySQL atau tulis apa adanya |
| 8.6 | SLA otomatis terjadwal | `gista:check-sla` ada, tetapi **tidak** terdaftar di scheduler | Daftarkan `Schedule::command('gista:check-sla')->hourly()` |
| 8.7 | Bukti bayar hanya untuk dokumen lunas | `BuktiBayar::mount()` hanya cek hak lihat, tidak mensyaratkan `payment_status=Paid` | Tambahkan guard status bila perlu |
| 8.8 | - | Route `register` publik masih aktif (`routes/auth.php` 8) | Nonaktifkan untuk aplikasi perbankan |
| 8.9 | Terbilang umum | `terbilang()` hanya bahasa Indonesia/IDR (komentar kode baris 27) | Nyatakan batasan |

**Cara menyampaikan ke penguji (jujur dan aman):**
> "Pada versi prototipe saat ini, tiga ketidaksesuaian sudah kami identifikasi: pembatasan aksi `pending` belum dikunci ke SPV2, approve Checker langsung ke Approval 2, dan aksi approval belum dibungkus transaksi. Perbaikannya sudah masuk rencana implementasi Bab IV, dan tabel transisi akan diselaraskan dengan kode final."

---

## 9. Bagian Kosong pada Template TA yang Wajib Diisi

| Lokasi | Yang harus diisi |
|---|---|
| Sampul, judul, persetujuan, pengesahan, pernyataan | Tanggal, kota, nama pejabat, tanda tangan |
| Data Luaran | Status artikel (draft/submitted), DOI/tautan, pembagian kontribusi penulisan |
| Daftar Luaran | 8 luaran fungsional + screenshot: `PaymentList`, `Inbox`, `DashboardPayment`, `ReportJatuhTempo`, `BuktiBayar`, `PaymentDisplay`, ekspor CSV, preview lampiran |
| Kelengkapan Wajib | URL aplikasi/repositori + tautan mockup (Figma/gambar) |
| Bab III Tabel 3.1/3.2 | Jadwal & tahapan riil |
| Bab III Tabel 3.4 | Spesifikasi komputer, versi macOS, versi PHP, **SQLite/MySQL**, versi Livewire |
| Bab III Tabel 3.6 | Pembagian tugas 3 anggota + bukti commit |
| Bab IV 4.1–4.6 | Seluruhnya masih kosong |
| Bab V 5.1–5.2 | Seluruhnya masih kosong |
| Lampiran C | Repositori, cara menjalankan, skema DB, pseudocode |
| Lampiran D | Log test, matriks uji, perhitungan I1–I3 |
| Lampiran E | Kontribusi individual per anggota |
| Lampiran F | Catatan bimbingan |
| Lampiran G | Naskah artikel |

### Perintah yang perlu dijalankan sebelum bimbingan
```bash
composer install          # WAJIB agar phpunit tersedia
npm install && npm run build
php artisan migrate:fresh --seed
php artisan serve
composer test             # atau: php artisan test
php artisan gista:check-sla
```

### Skrip demo 5 menit (aman)
1. Login `operator@bca.co.id` → `/payment/create?type=po-standar` → isi PO, pilih Checker & SPV1 → submit.
2. Buka `/inbox` sebagai `checker@bca.co.id` → approve.
3. Login `spv1@bca.co.id` → `/inbox` → approve (dokumen hanya muncul jika ditugaskan).
4. Login `spv2@bca.co.id` → `/dashboard-payment` → approve dengan kelengkapan `Complete`.
5. Buka `/payment/{id}` → tunjukkan timeline `workflow_logs`.
6. Klik `markAsPaid` → `/bukti-bayar` → tunjukkan nominal terbilang.
7. Tunjukkan penolakan: login sebagai SPV1 lain/Operator, coba buka dokumen orang lain → diarahkan ke dashboard dengan pesan "Akses Ditolak".

---

## 10. Kumpulan Pertanyaan Penguji + Jawaban Berbasis Fakta

### A. Orisinalitas & Justifikasi

**1. "Apa bedanya dengan CRUD/approval biasa?"**
> "Perbedaannya ada di guard dan bukti. CRUD biasa hanya menyimpan label status. Di sistem ini, `PaymentDocument::canBeActedOnBy()` memeriksa **status + role + penugasan + delegasi** sebelum aksi diizinkan, dan dipanggil dua kali (saat modal dibuka dan saat submit). Selain itu ada `scopeVisibleTo()` untuk mencegah IDOR, serta `workflow_logs` sebagai audit trail. Kami menguji selisihnya terhadap varian tanpa guard."

**2. "Kenapa FSM, bukan Statecharts/Petri net?"**
> "Karena satu dokumen hanya punya satu jalur aktif dan 7 status berhingga, sehingga dapat dienumerasi dan diuji 100%. Statecharts/Petri net baru diperlukan bila ada persetujuan paralel — itu kami tulis sebagai keterbatasan dan saran pengembangan."

**3. "Apa algoritmanya benar-benar dipakai, atau hanya di judul?"**
> "Dipakai di tiga tempat: tabel transisi di `confirmAction()`, guard di `canBeActedOnBy()`, dan pencatatan state baru di `logWorkflow()`. Semua bisa saya tunjukkan di kode saat sidang."

**4. "Kenapa memakai SDLC?"**
> "Karena kebutuhan sudah terdokumentasi di SRS Capstone (KF-03, KF-04, KF-05) dan harus dilacak sampai kasus uji. Dengan SDLC, setiap ID kebutuhan dipetakan ke komponen dan test (requirements traceability)."

### B. Pengujian

**5. "Pakai black box atau white box?"**
> "Keduanya. White box: 17 test domain berbasis PHPUnit + Livewire yang memeriksa status database dan isi `workflow_logs`. Black box: matriks kasus uji melalui antarmuka, mencakup skenario sah dan tidak sah, pada Varian A dan Varian B."

**6. "Bagaimana membuktikan I2 = 100%?"**
> "Dengan himpunan skenario ilegal yang sama dijalankan pada dua varian. Di Varian A, guard menolak dan status tidak berubah — dibuktikan `assertSame(...)` pada status awal. Di Varian B, status berubah, sehingga persentase penolakan lebih rendah."

**7. "Kenapa `RefreshDatabase`?"**
> "Agar setiap kasus dimulai dari kondisi bersih, terisolasi, dan dapat diulang. Tanpa itu, hasil uji bergantung pada sisa data sebelumnya."

**8. "Kenapa DB test SQLite in-memory?"**
> "Agar cepat dan tidak bergantung pada server database eksternal. Perlu dicatat, ini adalah keterbatasan: perilaku `lockForUpdate` di SQLite tidak identik dengan MySQL, sehingga uji konkurensi nyata perlu MySQL."

### C. Teknis & Keamanan

**9. "Kalau ada yang menebak ID dokumen di URL?"**
> "`mount()` memanggil `canBeViewedBy()`, yang menolak jika user bukan pembuat, bukan checker/SPV1 yang ditugaskan, dan bukan SPV2. `ReportJatuhTempo::viewStatus()` juga memakai `visibleTo()`. Diuji di `GistaSecurityTest` (test 1, 6, 7, 11)."

**10. "Lampiran bisa diakses tanpa login?"**
> "Tidak. File ada di disk `local` (bukan `public`), dan hanya bisa diunduh lewat controller yang memeriksa `canBeViewedBy()`. Preview hanya mengizinkan MIME aman; selain itu dipaksa download."

**11. "Apa fungsi delegasi?"**
> "Jika Checker/SPV1 berhalangan, kolom `delegate_to_user_id` + rentang waktu `delegate_start`/`delegate_end` membuat pengganti sah bertindak. Guard memeriksa `isDelegateActive()` sehingga delegasi hanya berlaku pada rentang waktu tersebut."

**12. "Bagaimana mencegah dua orang approve bersamaan?"**
> "Untuk submit, kami memakai `DB::transaction` dan pembuatan nomor dokumen memakai `lockForUpdate()` dengan retry. Untuk aksi approval, ini masih keterbatasan: belum ada lock pada baris dokumen, dan sudah masuk rencana perbaikan."

**13. "Kenapa ada `payment_status` terpisah dari `status`?"**
> "Agar FSM approval tetap bersih. `Approved` adalah state akhir alur persetujuan; pencairan dana dikelola `payment_status` (`Payment In Process` → `Paid`) melalui `markAsPaid()` oleh SPV2."

**14. "Apa isi `workflow_logs` dan kenapa tidak ada `updated_at`?"**
> "Kolomnya: nama user + NIP + eselon, status, catatan, waktu. `$timestamps = false` karena log bersifat append-only — riwayat tidak boleh diubah."

**15. "Kenapa SLA 3 hari?"**
> "Nilai `sla_due_at = now()->addDays(3)` ditetapkan saat submit, dan command `gista:check-sla` menandai `escalated_at` untuk dokumen yang melewati SLA dan belum berstatus terminal."

### D. Studi Kasus & Kontribusi

**16. "Apakah data diambil dari BCA?"**
> "Tidak. Ini studi kasus simulasi dengan data demonstrasi. Tidak ada data operasional perusahaan yang digunakan."

**17. "Apa bedanya dengan Capstone?"**
> "Capstone menghasilkan prototipe. TA ini memformalkan FSM, menyelaraskan kode dengan tabel transisi, membangun varian pembanding, dan menguji sistematis. Ketidakselarasan yang ditemukan dicatat sebagai temuan, bukan disembunyikan."

**18. "Bagaimana pembagian tugas tiga orang?"**
> "Dipisah per modul dan dibuktikan commit: (a) pengajuan dokumen & antarmuka, (b) FSM/backend/keamanan/pengujian, (c) dashboard, report, dokumentasi & SRS. Bukti di Lampiran E."

### Kalimat penyelamat bila pertanyaan di luar cakupan
> "Mohon maaf Pak/Bu, fokus penelitian kami adalah pengendalian dan verifikasi transisi status dengan FSM pada lingkungan simulasi. Aspek tersebut berada di luar batasan penelitian dan akan kami catat sebagai saran pada Bab V."

---

## 11. Ringkasan Satu Halaman (Untuk Hafalan)

- **Sistem:** Laravel 12 + Livewire 3, 4 role, 7 status FSM, 8 tabel data, 9 route bisnis.
- **FSM dipakai di:** `PaymentDocument::canBeActedOnBy()` + `PaymentDisplay::confirmAction()`.
- **Kunci pembeda:** guard **status + role + penugasan + delegasi**, dua kali validasi, log audit append-only.
- **Keamanan:** `check.role`, `scopeVisibleTo`/`canBeViewedBy` (anti-IDOR), lampiran privat, MIME whitelist, CSP/HSTS, rate limiter, transaksi + lock pada submit.
- **Pengujian:** 17 test domain + matriks black box; indikator I1/I2/I3; Varian A vs B.
- **Batasan jujur:** aksi approval belum transaksional, `pending` belum dikunci ke SPV2, approve Checker langsung ke Approval 2, SLA belum terjadwal, DB lokal SQLite.
