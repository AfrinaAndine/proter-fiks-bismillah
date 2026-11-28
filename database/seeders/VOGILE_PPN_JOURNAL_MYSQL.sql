-- VOGILE: akun PPN dan pemisahan PPN pada Jurnal Umum.
-- Target: MySQL 8+ / MariaDB yang mendukung INSERT ... SELECT dan subquery.
-- Jalankan setelah backup database. Script ini aman diulang untuk baris PPN
-- karena setiap pasangan PPN diperiksa berdasarkan source dan akun/uraian.
--
-- Kode 1107 dan 2105 adalah kode usulan mengikuti urutan COA VOGILE yang ada.
-- Jika perusahaan mempunyai kode COA resmi berbeda, ubah kode sebelum menjalankan.

START TRANSACTION;

-- 1. Tambahkan dua akun yang dibutuhkan transaksi PPN.
INSERT INTO `chart_of_accounts`
    (`code`, `name`, `category`, `normal_balance`, `account_group`, `usage_description`, `status`, `created_at`, `updated_at`)
SELECT
    '1107', 'PPN Masukan', 'Aset', 'debit', 'Aset Lancar',
    'PPN atas pembelian; pengakuan sebagai pajak masukan mengikuti kebijakan perusahaan',
    'active', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `chart_of_accounts`
    WHERE `code` = '1107' OR `name` = 'PPN Masukan'
);

INSERT INTO `chart_of_accounts`
    (`code`, `name`, `category`, `normal_balance`, `account_group`, `usage_description`, `status`, `created_at`, `updated_at`)
SELECT
    '2105', 'PPN Keluaran', 'Liabilitas', 'credit', 'Liabilitas Jangka Pendek',
    'PPN atas penjualan; saldo mengikuti kewajiban pajak perusahaan',
    'active', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `chart_of_accounts`
    WHERE `code` = '2105' OR `name` = 'PPN Keluaran'
);

-- Pemeriksaan benturan kode/nama. Jika hasil menunjukkan akun tidak ada,
-- hentikan dan sesuaikan kode COA terlebih dahulu.
SELECT `code`, `name`, `category`, `normal_balance`, `status`
FROM `chart_of_accounts`
WHERE `name` IN ('PPN Masukan', 'PPN Keluaran')
   OR `code` IN ('1107', '2105')
ORDER BY `code`;

-- 2. Backfill pembelian terverifikasi yang jurnal lamanya masih 2 baris.
-- Baris persediaan dan Kas/Utang diubah dari total bruto menjadi DPP.
UPDATE `journal_entries` je
JOIN `purchases` p
  ON p.`invoice_number` = je.`source_id`
SET
  je.`debit` = CASE WHEN je.`debit` > 0 THEN ROUND(p.`total` - COALESCE(p.`tax_amount`, 0), 2) ELSE je.`debit` END,
  je.`credit` = CASE WHEN je.`credit` > 0 THEN ROUND(p.`total` - COALESCE(p.`tax_amount`, 0), 2) ELSE je.`credit` END,
  je.`updated_at` = NOW()
WHERE je.`source_type` = 'purchase'
  AND p.`status` = 'verified'
  AND COALESCE(p.`tax_amount`, 0) > 0
  AND EXISTS (SELECT 1 FROM `chart_of_accounts` vat WHERE vat.`name` = 'PPN Masukan' AND vat.`status` = 'active')
  AND je.`description` NOT LIKE '%PPN%';

-- Debit PPN Masukan.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'purchase', p.`invoice_number`, vat.`code`, p.`tax_amount`, 0,
       CONCAT('PPN Masukan Pembelian ', p.`invoice_number`), p.`transaction_date`, NOW(), NOW()
FROM `purchases` p
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Masukan' AND vat.`status` = 'active'
JOIN `journal_entries` base_credit
  ON base_credit.`source_type` = 'purchase'
 AND base_credit.`source_id` = p.`invoice_number`
 AND base_credit.`credit` > 0
 AND base_credit.`description` NOT LIKE '%PPN%'
WHERE p.`status` = 'verified'
  AND COALESCE(p.`tax_amount`, 0) > 0
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'purchase'
        AND existing.`source_id` = p.`invoice_number`
        AND existing.`account_code` = vat.`code`
  );

-- Kredit Kas/Utang sebesar PPN pembelian.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'purchase', p.`invoice_number`, base_credit.`account_code`, 0, p.`tax_amount`,
       CONCAT('PPN Masukan Pembelian ', p.`invoice_number`), p.`transaction_date`, NOW(), NOW()
FROM `purchases` p
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Masukan' AND vat.`status` = 'active'
JOIN `journal_entries` base_credit
  ON base_credit.`source_type` = 'purchase'
 AND base_credit.`source_id` = p.`invoice_number`
 AND base_credit.`credit` > 0
 AND base_credit.`description` NOT LIKE '%PPN%'
WHERE p.`status` = 'verified'
  AND COALESCE(p.`tax_amount`, 0) > 0
  AND EXISTS (
      SELECT 1 FROM `journal_entries` vat_debit
      WHERE vat_debit.`source_type` = 'purchase'
        AND vat_debit.`source_id` = p.`invoice_number`
        AND vat_debit.`account_code` = vat.`code`
        AND vat_debit.`debit` > 0
  )
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'purchase'
        AND existing.`source_id` = p.`invoice_number`
        AND existing.`description` = CONCAT('PPN Masukan Pembelian ', p.`invoice_number`)
        AND existing.`credit` > 0
  );

-- 3. Backfill penjualan terverifikasi.
UPDATE `journal_entries` je
JOIN `sales` s ON s.`id` = je.`source_id`
SET
  je.`debit` = CASE WHEN je.`debit` > 0 THEN ROUND(s.`total` - COALESCE(s.`tax_amount`, 0), 2) ELSE je.`debit` END,
  je.`credit` = CASE WHEN je.`credit` > 0 THEN ROUND(s.`total` - COALESCE(s.`tax_amount`, 0), 2) ELSE je.`credit` END,
  je.`updated_at` = NOW()
WHERE je.`source_type` = 'sale_revenue'
  AND s.`status` = 'verified'
  AND COALESCE(s.`tax_amount`, 0) > 0
  AND EXISTS (SELECT 1 FROM `chart_of_accounts` vat WHERE vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active')
  AND je.`description` NOT LIKE '%PPN%';

-- Debit Kas/Piutang sebesar PPN penjualan.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'sale_revenue', s.`id`, base_debit.`account_code`, s.`tax_amount`, 0,
       CONCAT('PPN Keluaran Penjualan ', s.`id`), s.`transaction_date`, NOW(), NOW()
FROM `sales` s
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active'
JOIN `journal_entries` base_debit
  ON base_debit.`source_type` = 'sale_revenue'
 AND base_debit.`source_id` = s.`id`
 AND base_debit.`debit` > 0
 AND base_debit.`description` NOT LIKE '%PPN%'
WHERE s.`status` = 'verified'
  AND COALESCE(s.`tax_amount`, 0) > 0
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'sale_revenue'
        AND existing.`source_id` = s.`id`
        AND existing.`account_code` = vat.`code`
  );

-- Kredit PPN Keluaran.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'sale_revenue', s.`id`, vat.`code`, 0, s.`tax_amount`,
       CONCAT('PPN Keluaran Penjualan ', s.`id`), s.`transaction_date`, NOW(), NOW()
FROM `sales` s
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active'
WHERE s.`status` = 'verified'
  AND COALESCE(s.`tax_amount`, 0) > 0
  AND EXISTS (
      SELECT 1 FROM `journal_entries` vat_debit
      WHERE vat_debit.`source_type` = 'sale_revenue'
        AND vat_debit.`source_id` = s.`id`
        AND vat_debit.`description` = CONCAT('PPN Keluaran Penjualan ', s.`id`)
        AND vat_debit.`debit` > 0
  )
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'sale_revenue'
        AND existing.`source_id` = s.`id`
        AND existing.`account_code` = vat.`code`
  );

-- 4. Backfill retur pembelian terverifikasi.
UPDATE `journal_entries` je
JOIN `purchase_returns` pr ON pr.`return_number` = je.`source_id`
SET
  je.`debit` = CASE WHEN je.`debit` > 0 THEN pr.`taxable_amount` ELSE je.`debit` END,
  je.`credit` = CASE WHEN je.`credit` > 0 THEN pr.`taxable_amount` ELSE je.`credit` END,
  je.`updated_at` = NOW()
WHERE je.`source_type` = 'purchase_return'
  AND pr.`status` = 'verified'
  AND COALESCE(pr.`tax_amount`, 0) > 0
  AND EXISTS (SELECT 1 FROM `chart_of_accounts` vat WHERE vat.`name` = 'PPN Masukan' AND vat.`status` = 'active')
  AND je.`description` NOT LIKE '%PPN%';

-- Debit Kas/Utang sebesar PPN retur pembelian.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'purchase_return', pr.`return_number`, base_debit.`account_code`, pr.`tax_amount`, 0,
       CONCAT('Pembalikan PPN Masukan Retur Pembelian ', pr.`return_number`), pr.`transaction_date`, NOW(), NOW()
FROM `purchase_returns` pr
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Masukan' AND vat.`status` = 'active'
JOIN `journal_entries` base_debit
  ON base_debit.`source_type` = 'purchase_return'
 AND base_debit.`source_id` = pr.`return_number`
 AND base_debit.`debit` > 0
 AND base_debit.`description` NOT LIKE '%PPN%'
WHERE pr.`status` = 'verified'
  AND COALESCE(pr.`tax_amount`, 0) > 0
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'purchase_return'
        AND existing.`source_id` = pr.`return_number`
        AND existing.`description` = CONCAT('Pembalikan PPN Masukan Retur Pembelian ', pr.`return_number`)
        AND existing.`debit` > 0
        AND existing.`account_code` = base_debit.`account_code`
  );

-- Kredit PPN Masukan untuk membalik pajak pembelian.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'purchase_return', pr.`return_number`, vat.`code`, 0, pr.`tax_amount`,
       CONCAT('Pembalikan PPN Masukan Retur Pembelian ', pr.`return_number`), pr.`transaction_date`, NOW(), NOW()
FROM `purchase_returns` pr
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Masukan' AND vat.`status` = 'active'
WHERE pr.`status` = 'verified'
  AND COALESCE(pr.`tax_amount`, 0) > 0
  AND EXISTS (
      SELECT 1 FROM `journal_entries` vat_debit
      WHERE vat_debit.`source_type` = 'purchase_return'
        AND vat_debit.`source_id` = pr.`return_number`
        AND vat_debit.`description` = CONCAT('Pembalikan PPN Masukan Retur Pembelian ', pr.`return_number`)
        AND vat_debit.`debit` > 0
  )
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'purchase_return'
        AND existing.`source_id` = pr.`return_number`
        AND existing.`account_code` = vat.`code`
        AND existing.`credit` > 0
  );

-- 5. Backfill retur penjualan terverifikasi.
UPDATE `journal_entries` je
JOIN `sale_returns` sr ON sr.`return_number` = je.`source_id`
SET
  je.`debit` = CASE WHEN je.`debit` > 0 THEN sr.`taxable_amount` ELSE je.`debit` END,
  je.`credit` = CASE WHEN je.`credit` > 0 THEN sr.`taxable_amount` ELSE je.`credit` END,
  je.`updated_at` = NOW()
WHERE je.`source_type` = 'sale_return'
  AND sr.`status` = 'verified'
  AND COALESCE(sr.`tax_amount`, 0) > 0
  AND EXISTS (SELECT 1 FROM `chart_of_accounts` vat WHERE vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active')
  AND je.`description` NOT LIKE '%PPN%';

-- Debit PPN Keluaran untuk membalik pajak penjualan.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'sale_return', sr.`return_number`, vat.`code`, sr.`tax_amount`, 0,
       CONCAT('Pembalikan PPN Keluaran Retur Penjualan ', sr.`return_number`), sr.`transaction_date`, NOW(), NOW()
FROM `sale_returns` sr
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active'
JOIN `journal_entries` base_credit
  ON base_credit.`source_type` = 'sale_return'
 AND base_credit.`source_id` = sr.`return_number`
 AND base_credit.`credit` > 0
 AND base_credit.`description` NOT LIKE '%PPN%'
WHERE sr.`status` = 'verified'
  AND COALESCE(sr.`tax_amount`, 0) > 0
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'sale_return'
        AND existing.`source_id` = sr.`return_number`
        AND existing.`account_code` = vat.`code`
        AND existing.`debit` > 0
  );

-- Kredit Kas/Piutang untuk nilai PPN retur penjualan.
INSERT INTO `journal_entries`
    (`source_type`, `source_id`, `account_code`, `debit`, `credit`, `description`, `entry_date`, `created_at`, `updated_at`)
SELECT 'sale_return', sr.`return_number`, base_credit.`account_code`, 0, sr.`tax_amount`,
       CONCAT('Pembalikan PPN Keluaran Retur Penjualan ', sr.`return_number`), sr.`transaction_date`, NOW(), NOW()
FROM `sale_returns` sr
JOIN `chart_of_accounts` vat ON vat.`name` = 'PPN Keluaran' AND vat.`status` = 'active'
JOIN `journal_entries` base_credit
  ON base_credit.`source_type` = 'sale_return'
 AND base_credit.`source_id` = sr.`return_number`
 AND base_credit.`credit` > 0
 AND base_credit.`description` NOT LIKE '%PPN%'
WHERE sr.`status` = 'verified'
  AND COALESCE(sr.`tax_amount`, 0) > 0
  AND EXISTS (
      SELECT 1 FROM `journal_entries` vat_debit
      WHERE vat_debit.`source_type` = 'sale_return'
        AND vat_debit.`source_id` = sr.`return_number`
        AND vat_debit.`account_code` = vat.`code`
        AND vat_debit.`debit` > 0
  )
  AND NOT EXISTS (
      SELECT 1 FROM `journal_entries` existing
      WHERE existing.`source_type` = 'sale_return'
        AND existing.`source_id` = sr.`return_number`
        AND existing.`description` = CONCAT('Pembalikan PPN Keluaran Retur Penjualan ', sr.`return_number`)
        AND existing.`credit` > 0
  );

COMMIT;

-- 6. Pemeriksaan akhir: saldo debit/kredit harus sama per transaksi sumber.
SELECT `source_type`, `source_id`, SUM(`debit`) AS total_debit, SUM(`credit`) AS total_kredit,
       ROUND(SUM(`debit`) - SUM(`credit`), 2) AS selisih
FROM `journal_entries`
WHERE `source_type` IN ('purchase', 'sale_revenue', 'purchase_return', 'sale_return')
GROUP BY `source_type`, `source_id`
HAVING ABS(SUM(`debit`) - SUM(`credit`)) >= 0.01
ORDER BY `source_type`, `source_id`;

-- Hasil pemeriksaan terakhir idealnya kosong. Jika ada baris, jangan ditutup
-- sebagai final sebelum jurnal transaksi tersebut diperiksa secara manual.
