<?php

namespace Database\Seeders;

use App\Backend\Models\AdditionalCost;
use App\Backend\Models\CostAllocation;
use App\Backend\Models\DocumentAttachment;
use App\Backend\Models\EsgRecord;
use App\Backend\Models\PaymentDocument;
use App\Backend\Models\PaymentItem;
use App\Backend\Models\TaxInvoice;
use App\Backend\Models\User;
use App\Backend\Models\WorkflowLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureDummyPdfFiles();

        // Pastikan 4 user utama tersedia (aman jika dijalankan berulang)
        $operator = User::firstOrCreate(
            ['email' => 'operator'],
            [
                'name' => 'Operator Kanwil 1',
                'password' => Hash::make('password'),
                'nip' => '97000074',
                'eselon' => 'S6',
                'role' => 'operator',
                'unit_kerja' => 'KEPALA KANWIL KANWIL I (BANDUNG)',
                'kode_cabang' => '0971',
            ]
        );

        $checker = User::firstOrCreate(
            ['email' => 'checker'],
            [
                'name' => 'Kabiro Pengadaan Logistik',
                'password' => Hash::make('password'),
                'nip' => 'S30998031',
                'eselon' => 'S3 1',
                'role' => 'checker',
                'unit_kerja' => 'KABIRO PENGADAAN LOGISTIK',
                'kode_cabang' => '0998',
            ]
        );

        $spv1 = User::firstOrCreate(
            ['email' => 'spv1'],
            [
                'name' => 'Rupiyanto',
                'password' => Hash::make('password'),
                'nip' => 'u932337',
                'eselon' => 'S4',
                'role' => 'spv1',
                'unit_kerja' => 'KAUR ADM PEMBAYARAN & ANGGARAN',
                'kode_cabang' => '0971',
            ]
        );

        $spv2 = User::firstOrCreate(
            ['email' => 'spv2'],
            [
                'name' => 'Yohanes Ade Marga Dwi Putra',
                'password' => Hash::make('password'),
                'nip' => 'u063775',
                'eselon' => 'S7A',
                'role' => 'spv2',
                'unit_kerja' => 'BIRO PENGOLAHAN PEMBAYARAN KEMITRAAN',
                'kode_cabang' => '0998',
            ]
        );

        // User tambahan untuk skenario delegasi / cabang lain
        User::firstOrCreate(
            ['email' => 'operator2'],
            [
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password'),
                'nip' => '97000112',
                'eselon' => 'S6',
                'role' => 'operator',
                'unit_kerja' => 'KCU DAGO BANDUNG',
                'kode_cabang' => '0972',
            ]
        );

        // 1. Draft (PO Standar)
        $this->seedDocument('OPTG25000461', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25002101',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000019201',
            'vendor_name' => 'PT. NUSANTARA PRINTAMA',
            'description' => 'Pengadaan Formulir & Alat Tulis Kantor KCU Bandung',
            'currency' => 'IDR',
            'status' => 'Draft',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->addDays(12)->toDateString(),
            'vendor_invoice_number' => 'INV/NP/2025/0412',
            'vendor_invoice_date' => now()->subDays(1)->toDateString(),
            'dpp_account_number' => '1390887761',
            'dpp_account_name' => 'PT NUSANTARA PRINTAMA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'ppn_account_number' => '1390887761',
            'ppn_account_name' => 'PT NUSANTARA PRINTAMA',
            'ppn_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 4500000.00,
            'total_ppn' => 495000.00,
            'total_pph' => 0.00,
            'total_payment' => 4995000.00,
            'payment_notes' => 'Draft pengadaan ATK Q4',
            'created_by' => $operator->id,
            'last_modified_by' => $operator->nip . ' - ' . $operator->name,
        ], function (PaymentDocument $doc) use ($operator) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'B0000812',
                'item_name' => 'Kertas & Formulir Operasional',
                'dc_number' => 'DC25002101-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => null,
                'nominal' => 4500000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '691021',
                'coa_name' => 'Biaya Percetakan & ATK',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'cost_center_name' => 'SUPPORT KCU BANDUNG',
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Draft',
                'notes' => 'Dokumen disimpan sebagai draft oleh operator',
                'created_at' => now()->subHours(3),
            ]);
        });

        // 2. Waiting for Checker (muncul di Inbox Checker)
        $this->seedDocument('OPTG25000462', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25002105',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000021455',
            'vendor_name' => 'PT. MITRA TEKNOLOGI ABADI',
            'description' => 'Pengadaan Perangkat Jaringan & Switch Cabang Kanwil I',
            'currency' => 'IDR',
            'status' => 'Waiting for Checker',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->addDays(4)->toDateString(),
            'vendor_invoice_number' => 'MTA-INV-2025-882',
            'vendor_invoice_date' => now()->subDays(2)->toDateString(),
            'dpp_account_number' => '2810445590',
            'dpp_account_name' => 'PT MITRA TEKNOLOGI ABADI',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'ppn_account_number' => '2810445590',
            'ppn_account_name' => 'PT MITRA TEKNOLOGI ABADI',
            'ppn_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 25000000.00,
            'total_ppn' => 2750000.00,
            'total_pph' => 500000.00,
            'total_payment' => 27250000.00,
            'payment_notes' => 'Pembayaran perangkat jaringan KCU',
            'created_by' => $operator->id,
            'checker_id' => $checker->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $operator->nip . ' - ' . $operator->name,
            'submitted_at' => now()->subHours(6),
            'sla_due_at' => now()->addHours(18),
        ], function (PaymentDocument $doc) use ($operator) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'B0001094',
                'item_name' => 'Managed Switch 24-Port Gigabit',
                'dc_number' => 'DC25002105-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 23 (2%)',
                'nominal' => 25000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '692010',
                'coa_name' => 'Biaya Pemeliharaan Hardware & Jaringan',
                'sub_coa' => '01',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'cost_center_name' => 'SUPPORT KCU BANDUNG',
            ]);
            TaxInvoice::create([
                'payment_document_id' => $doc->id,
                'type' => 'Standar',
                'invoice_number' => '010.004-25.88201944',
                'invoice_date' => now()->subDays(2)->toDateString(),
                'currency' => 'IDR',
                'tax_rate' => 11,
                'dpp_idr' => 25000000.00,
                'ppn_idr' => 2750000.00,
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Invoice Vendor',
                'file_path' => 'attachments/dummy_invoice_vendor.pdf',
                'file_name' => 'Invoice_MTA_2025_882.pdf',
                'notes' => 'Invoice asli + Faktur Pajak',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Dokumen Pendukung Lainnya',
                'file_path' => 'attachments/dummy_bast.pdf',
                'file_name' => 'BAST_Switch_KCU_Bandung.pdf',
                'notes' => 'Berita Acara Serah Terima Barang',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Waiting for Checker',
                'notes' => 'Diajukan ke Checker untuk verifikasi awal kelengkapan PO',
                'created_at' => now()->subHours(6),
            ]);
        });

        // 3. Waiting for Approval 1 — Jatuh Tempo Hari Ini (PO Register + CostAllocation + AdditionalCost)
        $this->seedDocument('OPTG25000463', [
            'po_type' => 'PO Register',
            'po_number' => 'PORG25000812',
            'po_termin_type' => 'PO Termin',
            'vendor_code' => '1000033410',
            'vendor_name' => 'PT. SOLUSI ENERGI PRIMA',
            'description' => 'Pembayaran Pemeliharaan UPS & Genset Gedung Kanwil I',
            'currency' => 'IDR',
            'status' => 'Waiting for Approval 1',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->toDateString(), // Jatuh Tempo Hari Ini
            'vendor_invoice_number' => 'SEP/2025/XI/091',
            'vendor_invoice_date' => now()->subDays(4)->toDateString(),
            'dpp_account_number' => '5400112233',
            'dpp_account_name' => 'PT SOLUSI ENERGI PRIMA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'ppn_account_number' => '5400112233',
            'ppn_account_name' => 'PT SOLUSI ENERGI PRIMA',
            'ppn_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 18000000.00,
            'total_ppn' => 1980000.00,
            'total_pph' => 360000.00,
            'total_additional_cost' => 350000.00,
            'total_discount' => 0.00,
            'total_penalty' => 0.00,
            'total_payment' => 19970000.00,
            'payment_notes' => 'Termin 2 jasa maintenance genset',
            'created_by' => $operator->id,
            'checker_id' => $checker->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $checker->nip . ' - ' . $checker->name,
            'submitted_at' => now()->subDays(1),
            'sla_due_at' => now()->addHours(12),
        ], function (PaymentDocument $doc) use ($operator, $checker) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'J0000412',
                'item_name' => 'Jasa Maintenance Preventive Genset 500 kVA',
                'dc_number' => 'DC25000812-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 23 (2%)',
                'nominal' => 18000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '691144',
                'coa_name' => 'Biaya Pemeliharaan Mesin & Gedung',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'cost_center_name' => 'KANWIL I BANDUNG',
            ]);
            TaxInvoice::create([
                'payment_document_id' => $doc->id,
                'type' => 'Standar',
                'invoice_number' => '010.005-25.33190021',
                'invoice_date' => now()->subDays(4)->toDateString(),
                'currency' => 'IDR',
                'tax_rate' => 11,
                'dpp_idr' => 18000000.00,
                'ppn_idr' => 1980000.00,
            ]);
            AdditionalCost::create([
                'payment_document_id' => $doc->id,
                'type' => 'Biaya Tambahan (Db)',
                'coa' => '691144',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'amount' => 350000.00,
            ]);
            CostAllocation::create([
                'payment_document_id' => $doc->id,
                'item_description' => 'Alokasi Biaya Maintenance Gedung Utama',
                'amount' => 12000000.00,
                'cost_center' => 'C00971033',
                'notes' => 'Beban unit Kanwil I',
            ]);
            CostAllocation::create([
                'payment_document_id' => $doc->id,
                'item_description' => 'Alokasi Biaya Support Area KCU Bandung',
                'amount' => 6000000.00,
                'cost_center' => 'C00008600',
                'notes' => 'Sharing beban KCU Bandung',
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Invoice Vendor',
                'file_path' => 'attachments/dummy_invoice_vendor.pdf',
                'file_name' => 'Invoice_SEP_091.pdf',
                'notes' => 'Invoice termin 2',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan PO Register maintenance genset',
                'created_at' => now()->subDays(1),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $checker->name . ' - ' . $checker->nip . ' - ' . $checker->eselon,
                'user_eselon' => $checker->eselon,
                'status' => 'Waiting for Approval 1',
                'notes' => 'Checker selesai verifikasi, diteruskan ke Supervisor 1',
                'created_at' => now()->subHours(18),
            ]);
        });

        // 4. Waiting for Approval 2 — PO Sewa + ESG + Jatuh Tempo H+2 (Outstanding Dashboard SPV2)
        $this->seedDocument('OPTG25000464', [
            'po_type' => 'PO Sewa',
            'po_number' => 'POSW25000319',
            'po_termin_type' => 'PO Termin',
            'rental_contract_number' => 'PKS/BCA-KW1/2025/088',
            'rental_period' => 'Januari 2025 - Desember 2025',
            'rental_term_number' => 11,
            'rental_term_amount' => 45000000.00,
            'vendor_code' => '1000044910',
            'vendor_name' => 'PT. GRAHA PROPERTI SENTOSA',
            'description' => 'Pembayaran Sewa Gedung KCP Buah Batu & Utilitas Listrik/Air',
            'currency' => 'IDR',
            'status' => 'Waiting for Approval 2',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->addDays(2)->toDateString(), // Jatuh Tempo H+2
            'vendor_invoice_number' => 'GPS/SEWA/2025/11',
            'vendor_invoice_date' => now()->subDays(5)->toDateString(),
            'dpp_account_number' => '7770192834',
            'dpp_account_name' => 'PT GRAHA PROPERTI SENTOSA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'ppn_account_number' => '7770192834',
            'ppn_account_name' => 'PT GRAHA PROPERTI SENTOSA',
            'ppn_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 45000000.00,
            'total_ppn' => 4950000.00,
            'total_pph' => 4500000.00,
            'total_additional_cost' => 1500000.00,
            'total_discount' => 500000.00,
            'total_penalty' => 0.00,
            'total_payment' => 46450000.00,
            'payment_notes' => 'Sewa gedung termin ke-11 + tagihan listrik gedung',
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $spv1->nip . ' - ' . $spv1->name,
            'submitted_at' => now()->subDays(2),
            'sla_due_at' => now()->addDays(1),
        ], function (PaymentDocument $doc) use ($operator, $spv1) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'S0000105',
                'item_name' => 'Sewa Ruang Kantor KCP Buah Batu (Termin 11)',
                'dc_number' => 'DC25000319-0011',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 4(2) Final (10%)',
                'nominal' => 45000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '691501',
                'coa_name' => 'Biaya Sewa Gedung Kantor',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'cost_center_name' => 'KANWIL I BANDUNG',
            ]);
            TaxInvoice::create([
                'payment_document_id' => $doc->id,
                'type' => 'Standar',
                'invoice_number' => '010.009-25.55401928',
                'invoice_date' => now()->subDays(5)->toDateString(),
                'currency' => 'IDR',
                'tax_rate' => 11,
                'dpp_idr' => 45000000.00,
                'ppn_idr' => 4950000.00,
            ]);
            AdditionalCost::create([
                'payment_document_id' => $doc->id,
                'type' => 'Biaya Tambahan (Db)',
                'coa' => '691188',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'amount' => 1500000.00,
            ]);
            AdditionalCost::create([
                'payment_document_id' => $doc->id,
                'type' => 'Potongan (Kr)',
                'coa' => '691501',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'amount' => 500000.00,
            ]);
            EsgRecord::create([
                'payment_document_id' => $doc->id,
                'esg_type' => 'Listrik',
                'cost_center' => 'C00971033',
                'unit' => 'kwh',
                'usage_amount' => 3200.00,
                'unit_price' => 1444.70,
                'total_amount' => 4623040.00,
                'billing_period' => now()->format('m/Y'),
                'notes' => 'Pemakaian listrik KCP Buah Batu',
            ]);
            EsgRecord::create([
                'payment_document_id' => $doc->id,
                'esg_type' => 'Air',
                'cost_center' => 'C00971033',
                'unit' => 'M3',
                'usage_amount' => 85.00,
                'unit_price' => 12500.00,
                'total_amount' => 1062500.00,
                'billing_period' => now()->format('m/Y'),
                'notes' => 'Pemakaian air PDAM gedung KCP',
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Invoice Vendor',
                'file_path' => 'attachments/dummy_invoice_vendor.pdf',
                'file_name' => 'Invoice_Sewa_GPS_Termin11.pdf',
                'notes' => 'Invoice sewa bulanan',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Dokumen Pendukung Lainnya',
                'file_path' => 'attachments/dummy_kontrak_sewa.pdf',
                'file_name' => 'PKS_Sewa_BuahBatu_2025.pdf',
                'notes' => 'Perjanjian Kerja Sama Sewa Gedung',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan pembayaran PO Sewa termin ke-11',
                'created_at' => now()->subDays(2),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Waiting for Approval 2',
                'notes' => 'Disetujui Supervisor 1, diteruskan ke Biro Payment',
                'created_at' => now()->subDays(1)->subHours(4),
            ]);
        });

        // 5. Waiting for Approval 1 — Overdue SLA & Escalated (untuk dokumentasi badge Overdue)
        $this->seedDocument('OPTG25000465', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25001990',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000051200',
            'vendor_name' => 'CV. KARYA MANDIRI SEJAHTERA',
            'description' => 'Pengadaan Bahan Bakar Solar Genset & Kendaraan Operasional',
            'currency' => 'IDR',
            'status' => 'Waiting for Approval 1',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->toDateString(),
            'has_due_date_request' => true,
            'requested_due_date' => now()->addDays(3)->toDateString(),
            'delay_reason' => 'Menunggu verifikasi nota pengisian BBM',
            'delay_notes' => 'Mohon percepatan approval karena melewati SLA',
            'vendor_invoice_number' => 'KMS/BBM/2025/77',
            'vendor_invoice_date' => now()->subDays(6)->toDateString(),
            'dpp_account_number' => '3109981122',
            'dpp_account_name' => 'CV KARYA MANDIRI SEJAHTERA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 8400000.00,
            'total_ppn' => 924000.00,
            'total_pph' => 0.00,
            'total_payment' => 9324000.00,
            'payment_notes' => 'Tagihan BBM operasional Kanwil I (Overdue SLA)',
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $operator->nip . ' - ' . $operator->name,
            'submitted_at' => now()->subDays(4),
            'sla_due_at' => now()->subDays(2), // Melewati SLA!
            'escalated_at' => now()->subDay(),
            'escalated_to' => $spv2->id,
        ], function (PaymentDocument $doc) use ($operator) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'B0000441',
                'item_name' => 'Bahan Bakar Solar Industri',
                'dc_number' => 'DC25001990-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => null,
                'nominal' => 8400000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '691090',
                'coa_name' => 'Biaya Bahan Bakar & Pelumas',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'cost_center_name' => 'KANWIL I BANDUNG',
            ]);
            EsgRecord::create([
                'payment_document_id' => $doc->id,
                'esg_type' => 'Bahan Bakar',
                'cost_center' => 'C00971033',
                'unit' => 'liter',
                'usage_amount' => 1200.00,
                'unit_price' => 7000.00,
                'total_amount' => 8400000.00,
                'fuel_type' => 'Solar',
                'billing_period' => now()->format('m/Y'),
                'notes' => 'Konsumsi BBM genset cadangan & kendaraan dinas',
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Waiting for Approval 1',
                'notes' => 'Menunggu approval SPV 1 (SLA Terlewati / Escalated)',
                'created_at' => now()->subDays(4),
            ]);
        });

        // 6. Correction (Dikembalikan ke Operator untuk perbaikan)
        $this->seedDocument('OPTG25000466', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25002044',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000060112',
            'vendor_name' => 'PT. BINTANG KREASI DIGITAL',
            'description' => 'Jasa Pembuatan Materi Promosi & Signage Cabang Baru',
            'currency' => 'IDR',
            'status' => 'Correction',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Incomplete',
            'due_date' => now()->addDays(7)->toDateString(),
            'vendor_invoice_number' => 'BKD/2025/118',
            'vendor_invoice_date' => now()->subDays(3)->toDateString(),
            'dpp_account_number' => '4091122334',
            'dpp_account_name' => 'PT BINTANG KREASI DIGITAL',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 12500000.00,
            'total_ppn' => 1375000.00,
            'total_pph' => 250000.00,
            'total_payment' => 13625000.00,
            'payment_notes' => 'Perlu perbaikan nomor faktur pajak & lampiran BAST',
            'returned_from_status' => 'Waiting for Approval 1',
            'returned_by' => $spv1->id,
            'returned_at' => now()->subHours(5),
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $spv1->nip . ' - ' . $spv1->name,
            'submitted_at' => now()->subDays(2),
        ], function (PaymentDocument $doc) use ($operator, $spv1) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'J0000902',
                'item_name' => 'Produksi & Pemasangan Neon Box Cabang',
                'dc_number' => 'DC25002044-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 23 (2%)',
                'nominal' => 12500000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '693015',
                'coa_name' => 'Biaya Promosi & Publikasi',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'cost_center_name' => 'SUPPORT KCU BANDUNG',
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan pembayaran jasa signage cabang',
                'created_at' => now()->subDays(2),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Correction',
                'notes' => 'Nomor faktur pajak belum sesuai e-Faktur dan lampiran foto dokumentasi pemasangan belum diunggah.',
                'created_at' => now()->subHours(5),
            ]);
        });

        // 7. Pending — Ditahan sementara oleh SPV 2, Jatuh Tempo H+1
        $this->seedDocument('OPTG25000467', [
            'po_type' => 'PO Sewa',
            'po_number' => 'POSW25000287',
            'po_termin_type' => 'PO Termin',
            'rental_contract_number' => 'PKS/BCA-ATM/2024/112',
            'rental_period' => 'Juli 2024 - Juni 2026',
            'rental_term_number' => 17,
            'rental_term_amount' => 15000000.00,
            'vendor_code' => '1000072009',
            'vendor_name' => 'PT. RETAIL NUSANTARA JAYA',
            'description' => 'Sewa Lokasi Mesin ATM Center Mall Paris Van Java',
            'currency' => 'IDR',
            'status' => 'Pending',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->addDay()->toDateString(), // Jatuh Tempo H+1
            'vendor_invoice_number' => 'RNJ/ATM/2025/11-04',
            'vendor_invoice_date' => now()->subDays(7)->toDateString(),
            'dpp_account_number' => '0081122990',
            'dpp_account_name' => 'PT RETAIL NUSANTARA JAYA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 15000000.00,
            'total_ppn' => 1650000.00,
            'total_pph' => 1500000.00,
            'total_payment' => 15150000.00,
            'payment_notes' => 'Pending verifikasi SKB PPh Pasal 4 ayat 2',
            'pending_reason' => 'Menunggu konfirmasi bukti potong PPh 4(2) dan addendum perpanjangan ruang ATM.',
            'pending_by' => $spv2->id,
            'pending_at' => now()->subHours(8),
            'pending_from_status' => 'Waiting for Approval 2',
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $spv2->nip . ' - ' . $spv2->name,
            'submitted_at' => now()->subDays(3),
        ], function (PaymentDocument $doc) use ($operator, $spv1, $spv2) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'S0000210',
                'item_name' => 'Sewa Lahan ATM Center PVJ Bandung',
                'dc_number' => 'DC25000287-0017',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 4(2) Final (10%)',
                'nominal' => 15000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '691502',
                'coa_name' => 'Biaya Sewa Lokasi ATM',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00971033',
                'cost_center_name' => 'KANWIL I BANDUNG',
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan sewa ruang ATM termin 17',
                'created_at' => now()->subDays(3),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Waiting for Approval 2',
                'notes' => 'Disetujui SPV 1',
                'created_at' => now()->subDays(2),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv2->name . ' - ' . $spv2->nip . ' - ' . $spv2->eselon,
                'user_eselon' => $spv2->eselon,
                'status' => 'Pending',
                'notes' => 'Dipending Biro Payment: menunggu konfirmasi bukti potong & addendum.',
                'created_at' => now()->subHours(8),
            ]);
        });

        // 8. Approved (belum Paid) & Incomplete — untuk menu "Dokumen Belum Lengkap" & tombol "Proses Transfer Dana (Set Paid)"
        $this->seedDocument('OPTG25000468', [
            'po_type' => 'PO Register',
            'po_number' => 'PORG25000755',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000081450',
            'vendor_name' => 'PT. PRIMA KONSULTINDO UTAMA',
            'description' => 'Jasa Audit Keamanan Sistem Informasi Cabang',
            'currency' => 'IDR',
            'status' => 'Approved',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Incomplete',
            'due_date' => now()->addDays(1)->toDateString(),
            'vendor_invoice_number' => 'PKU-INV-2025-054',
            'vendor_invoice_date' => now()->subDays(6)->toDateString(),
            'dpp_account_number' => '6012233445',
            'dpp_account_name' => 'PT PRIMA KONSULTINDO UTAMA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 32000000.00,
            'total_ppn' => 3520000.00,
            'total_pph' => 640000.00,
            'total_payment' => 34880000.00,
            'payment_notes' => 'Disetujui dengan catatan kelengkapan hardcopy menyusul',
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'spv2_id' => $spv2->id,
            'last_modified_by' => $spv2->nip . ' - ' . $spv2->name,
            'submitted_at' => now()->subDays(4),
            'approved_at' => now()->subHours(10),
        ], function (PaymentDocument $doc) use ($operator, $spv1, $spv2) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'J0000711',
                'item_name' => 'Jasa Penetration Testing & Security Review',
                'dc_number' => 'DC25000755-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 23 (2%)',
                'nominal' => 32000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '694012',
                'coa_name' => 'Biaya Jasa Konsultan & Audit',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00998031',
                'cost_center_name' => 'BIRO PENGADAAN LOGISTIK',
            ]);
            TaxInvoice::create([
                'payment_document_id' => $doc->id,
                'type' => 'Standar',
                'invoice_number' => '010.002-25.77123009',
                'invoice_date' => now()->subDays(6)->toDateString(),
                'currency' => 'IDR',
                'tax_rate' => 11,
                'dpp_idr' => 32000000.00,
                'ppn_idr' => 3520000.00,
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan pembayaran jasa konsultan audit',
                'created_at' => now()->subDays(4),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Waiting for Approval 2',
                'notes' => 'Disetujui SPV 1',
                'created_at' => now()->subDays(2),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv2->name . ' - ' . $spv2->nip . ' - ' . $spv2->eselon,
                'user_eselon' => $spv2->eselon,
                'status' => 'Approved',
                'notes' => 'Disetujui Biro Payment (Incomplete: hardcopy invoice asli menyusul)',
                'created_at' => now()->subHours(10),
            ]);
        });

        // 9. Approved & Paid Lengkap (untuk dokumentasi halaman Bukti Bayar & Jurnal lengkap)
        $this->seedDocument('OPTG25000469', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25001610',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000090045',
            'vendor_name' => 'PT. SENTRAL KOMPUTER INDONESIA',
            'description' => 'Pengadaan 15 Unit Workstation Teller & Printer Passbook KCU Bandung',
            'currency' => 'IDR',
            'status' => 'Approved',
            'payment_status' => 'Paid',
            'document_completeness' => 'Completed',
            'due_date' => now()->subDays(2)->toDateString(),
            'vendor_invoice_number' => 'SKI/INV/2025/0991',
            'vendor_invoice_date' => now()->subDays(10)->toDateString(),
            'dpp_account_number' => '2170088991',
            'dpp_account_name' => 'PT SENTRAL KOMPUTER INDONESIA',
            'dpp_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'ppn_account_number' => '2170088991',
            'ppn_account_name' => 'PT SENTRAL KOMPUTER INDONESIA',
            'ppn_bank_name' => 'PT. BANK CENTRAL ASIA Tbk.',
            'total_dpp' => 112500000.00,
            'total_ppn' => 12375000.00,
            'total_pph' => 1687500.00,
            'total_additional_cost' => 500000.00,
            'total_discount' => 0.00,
            'total_penalty' => 0.00,
            'total_payment' => 123687500.00,
            'payment_notes' => 'Lunas via Transfer BCA - Pengadaan Hardware Teller',
            'created_by' => $operator->id,
            'checker_id' => $checker->id,
            'spv1_id' => $spv1->id,
            'spv2_id' => $spv2->id,
            'last_modified_by' => $spv2->nip . ' - ' . $spv2->name,
            'submitted_at' => now()->subDays(9),
            'approved_at' => now()->subDays(3),
            'paid_at' => now()->subDays(2),
        ], function (PaymentDocument $doc) use ($operator, $checker, $spv1, $spv2) {
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-1',
                'item_code' => 'B0002101',
                'item_name' => 'Workstation Desktop Teller Core i5',
                'dc_number' => 'DC25001610-0001',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 22 (1.5%)',
                'nominal' => 75000000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '152010',
                'coa_name' => 'Inventaris Peralatan Komputer',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'cost_center_name' => 'SUPPORT KCU BANDUNG',
            ]);
            PaymentItem::create([
                'payment_document_id' => $doc->id,
                'line_item_po' => '1.0-2',
                'item_code' => 'B0002108',
                'item_name' => 'Printer Passbook Olivetti PR2 Plus',
                'dc_number' => 'DC25001610-0002',
                'ppn_code' => 'M1 (11%)',
                'pph_code' => 'PPh 22 (1.5%)',
                'nominal' => 37500000.00,
                'status_dc' => 'Fully Received',
                'transaction_type' => 'Pembebanan Langsung',
                'coa' => '152010',
                'coa_name' => 'Inventaris Peralatan Komputer',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'cost_center_name' => 'SUPPORT KCU BANDUNG',
            ]);
            TaxInvoice::create([
                'payment_document_id' => $doc->id,
                'type' => 'Standar',
                'invoice_number' => '010.001-25.10293847',
                'invoice_date' => now()->subDays(10)->toDateString(),
                'currency' => 'IDR',
                'tax_rate' => 11,
                'dpp_idr' => 112500000.00,
                'ppn_idr' => 12375000.00,
            ]);
            AdditionalCost::create([
                'payment_document_id' => $doc->id,
                'type' => 'Biaya Tambahan (Db)',
                'coa' => '691084',
                'sub_coa' => '00',
                'product_code' => '000',
                'cost_center' => 'C00008600',
                'amount' => 500000.00,
            ]);
            CostAllocation::create([
                'payment_document_id' => $doc->id,
                'item_description' => 'Distribusi Perangkat KCU Bandung',
                'amount' => 75000000.00,
                'cost_center' => 'C00008600',
                'notes' => '10 unit workstation + 5 printer',
            ]);
            CostAllocation::create([
                'payment_document_id' => $doc->id,
                'item_description' => 'Distribusi Perangkat KCP Cimahi',
                'amount' => 37500000.00,
                'cost_center' => 'C00008612',
                'notes' => '5 unit workstation + 5 printer',
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Invoice Vendor',
                'file_path' => 'attachments/dummy_invoice_vendor.pdf',
                'file_name' => 'Invoice_SKI_0991.pdf',
                'notes' => 'Invoice bermaterai & Faktur Pajak',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            DocumentAttachment::create([
                'payment_document_id' => $doc->id,
                'doc_type' => 'Dokumen Pendukung Lainnya',
                'file_path' => 'attachments/dummy_bast.pdf',
                'file_name' => 'BAST_Perangkat_Teller.pdf',
                'notes' => 'BAST ditandatangani Kepala KCU',
                'uploaded_by' => $operator->nip . ' - ' . $operator->name,
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan pembayaran pengadaan hardware teller',
                'created_at' => now()->subDays(9),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $checker->name . ' - ' . $checker->nip . ' - ' . $checker->eselon,
                'user_eselon' => $checker->eselon,
                'status' => 'Waiting for Approval 1',
                'notes' => 'Verifikasi Checker sesuai DC & PO',
                'created_at' => now()->subDays(7),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Waiting for Approval 2',
                'notes' => 'Disetujui SPV 1',
                'created_at' => now()->subDays(5),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv2->name . ' - ' . $spv2->nip . ' - ' . $spv2->eselon,
                'user_eselon' => $spv2->eselon,
                'status' => 'Approved',
                'notes' => 'Disetujui Biro Payment (Complete)',
                'created_at' => now()->subDays(3),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv2->name . ' - ' . $spv2->nip . ' - ' . $spv2->eselon,
                'user_eselon' => $spv2->eselon,
                'status' => 'Paid',
                'notes' => 'Pembayaran ditransfer melalui sistem BCA',
                'created_at' => now()->subDays(2),
            ]);
        });

        // 10. Cancelled (untuk kelengkapan Report Jatuh Tempo)
        $this->seedDocument('OPTG25000470', [
            'po_type' => 'PO Standar',
            'po_number' => 'POST25001500',
            'po_termin_type' => 'PO Non Termin',
            'vendor_code' => '1000018186',
            'vendor_name' => 'PT. GISTA MAJU BERSAMA',
            'description' => 'Pembatalan Pengadaan Jasa Kurir Dokumen (Duplikat PO)',
            'currency' => 'IDR',
            'status' => 'Cancelled',
            'payment_status' => 'Payment In Process',
            'document_completeness' => 'Pending',
            'due_date' => now()->subDays(8)->toDateString(),
            'vendor_invoice_number' => 'GMB/2025/001-BATAL',
            'vendor_invoice_date' => now()->subDays(12)->toDateString(),
            'total_dpp' => 2500000.00,
            'total_ppn' => 275000.00,
            'total_pph' => 50000.00,
            'total_payment' => 2725000.00,
            'payment_notes' => 'Dibatalkan karena duplikasi nomor tagihan',
            'created_by' => $operator->id,
            'spv1_id' => $spv1->id,
            'last_modified_by' => $spv1->nip . ' - ' . $spv1->name,
            'submitted_at' => now()->subDays(11),
        ], function (PaymentDocument $doc) use ($operator, $spv1) {
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $operator->name . ' - ' . $operator->nip . ' - ' . $operator->eselon,
                'user_eselon' => $operator->eselon,
                'status' => 'Submitted',
                'notes' => 'Pengajuan awal jasa kurir dokumen',
                'created_at' => now()->subDays(11),
            ]);
            WorkflowLog::create([
                'payment_document_id' => $doc->id,
                'user_name' => $spv1->name . ' - ' . $spv1->nip . ' - ' . $spv1->eselon,
                'user_eselon' => $spv1->eselon,
                'status' => 'Cancelled',
                'notes' => 'Dibatalkan karena tagihan sudah diproses di OPTG sebelumnya.',
                'created_at' => now()->subDays(10),
            ]);
        });
    }

    private function seedDocument(string $optgNumber, array $attributes, callable $afterCreate): void
    {
        if (PaymentDocument::withTrashed()->where('optg_number', $optgNumber)->exists()) {
            return;
        }

        $doc = PaymentDocument::create(array_merge(['optg_number' => $optgNumber], $attributes));
        $afterCreate($doc);
    }

    private function ensureDummyPdfFiles(): void
    {
        $files = [
            'attachments/dummy_invoice_vendor.pdf' => 'Dummy Invoice Vendor - GISTA Payment Documentation',
            'attachments/dummy_bast.pdf' => 'Dummy Berita Acara Serah Terima (BAST) - GISTA',
            'attachments/dummy_kontrak_sewa.pdf' => 'Dummy Perjanjian Kerja Sama Sewa Gedung - GISTA',
        ];

        $disk = Storage::disk('local');

        foreach ($files as $path => $title) {
            if (! $disk->exists($path)) {
                $disk->put($path, $this->buildMinimalPdf($title));
            }
        }
    }

    private function buildMinimalPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 50 740 Td ({$escaped}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
