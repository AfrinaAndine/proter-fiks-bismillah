<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Models\PayablePayment;
use App\Models\ReceivablePayment;
use App\Models\OperationalExpense;
use App\Models\TaxTransaction;
use Illuminate\Validation\ValidationException;

/**
 * Membentuk jurnal berpasangan berdasarkan config/vogile_journal.php.
 * Akun diambil langsung dari tabel chart_of_accounts berdasarkan nama akun.
 * Tidak membutuhkan kolom identitas tambahan maupun tabel mapping akun.
 */
class JournalPostingService
{
    public function postPair(
        string $transactionType,
        string $conditionKey,
        string $sourceType,
        string $sourceId,
        string $entryDate,
        string $description,
        float $amount,
    ): void {
        $this->assertVerifiedSource($sourceType, $sourceId);
        if (! $this->mayPost($sourceType, $sourceId, 2)) {
            return;
        }

        $amount = $this->validateAmount($amount);
        if ($amount === 0.0) {
            return;
        }

        $mapping = config("vogile_journal.mappings.{$transactionType}.{$conditionKey}");
        if (! is_array($mapping) || empty($mapping['debit']) || empty($mapping['credit'])) {
            throw ValidationException::withMessages([
                'journal' => "Konfigurasi jurnal untuk {$transactionType} ({$conditionKey}) belum tersedia di config/vogile_journal.php.",
            ]);
        }

        $debitAccount = $this->resolveConfiguredAccount($mapping['debit']);
        $creditAccount = $this->resolveConfiguredAccount($mapping['credit']);

        $this->createPair($debitAccount, $creditAccount, $sourceType, $sourceId, $entryDate, $description, $amount);
    }

    /**
     * Posting transaksi yang memiliki DPP dan PPN secara terpisah.
     * Dua baris pertama mencatat DPP; dua baris berikutnya mencatat PPN.
     * Arah akun PPN dan akun lawannya diambil dari config/vogile_journal.php.
     */
    public function postTaxedPair(
        string $transactionType,
        string $conditionKey,
        string $sourceType,
        string $sourceId,
        string $entryDate,
        string $description,
        float $baseAmount,
        float $taxAmount,
    ): void {
        $this->assertVerifiedSource($sourceType, $sourceId);

        $baseAmount = $this->validateAmount($baseAmount);
        $taxAmount = $this->validateAmount($taxAmount);
        $expectedCount = ($baseAmount > 0 ? 2 : 0) + ($taxAmount > 0 ? 2 : 0);

        if ($expectedCount === 0 || ! $this->mayPost($sourceType, $sourceId, $expectedCount)) {
            return;
        }

        $mapping = config("vogile_journal.mappings.{$transactionType}.{$conditionKey}");
        if (! is_array($mapping) || empty($mapping['debit']) || empty($mapping['credit'])) {
            throw ValidationException::withMessages([
                'journal' => "Konfigurasi jurnal untuk {$transactionType} ({$conditionKey}) belum tersedia di config/vogile_journal.php.",
            ]);
        }

        if ($baseAmount > 0) {
            $this->createPair(
                $this->resolveConfiguredAccount($mapping['debit']),
                $this->resolveConfiguredAccount($mapping['credit']),
                $sourceType,
                $sourceId,
                $entryDate,
                $description,
                $baseAmount,
            );
        }

        if ($taxAmount > 0) {
            if (empty($mapping['tax_debit']) || empty($mapping['tax_credit'])) {
                throw ValidationException::withMessages([
                    'journal' => "Arah akun PPN untuk {$transactionType} ({$conditionKey}) belum lengkap di config/vogile_journal.php.",
                ]);
            }

            $taxDescription = match ($transactionType) {
                'purchase' => 'PPN Masukan Pembelian '.$sourceId,
                'purchase_return' => 'Pembalikan PPN Masukan Retur Pembelian '.$sourceId,
                'sale' => 'PPN Keluaran Penjualan '.$sourceId,
                'sale_return' => 'Pembalikan PPN Keluaran Retur Penjualan '.$sourceId,
                default => 'PPN '.$description,
            };

            $this->createPair(
                $this->resolveConfiguredAccount($mapping['tax_debit']),
                $this->resolveConfiguredAccount($mapping['tax_credit']),
                $sourceType,
                $sourceId,
                $entryDate,
                $taxDescription,
                $taxAmount,
            );
        }
    }

    /**
     * Posting beban: akun debit dipilih dari baris COA yang dipilih pada form,
     * sedangkan akun kredit diambil dari konfigurasi (misalnya akun Kas).
     */
    public function postPairWithSelectedDebit(
        string $debitAccountCode,
        string $creditAccountAlias,
        string $sourceType,
        string $sourceId,
        string $entryDate,
        string $description,
        float $amount,
    ): void {
        $this->assertVerifiedSource($sourceType, $sourceId);
        if (! $this->mayPost($sourceType, $sourceId, 2)) {
            return;
        }

        $amount = $this->validateAmount($amount);
        if ($amount === 0.0) {
            return;
        }

        $debitAccount = ChartOfAccount::query()
            ->where('code', $debitAccountCode)
            ->where('status', 'active')
            ->first();

        if (! $debitAccount) {
            throw ValidationException::withMessages([
                'journal' => 'Akun debit yang dipilih tidak ditemukan atau tidak aktif pada Master COA.',
            ]);
        }

        $creditAccount = $this->resolveConfiguredAccount($creditAccountAlias);
        $this->createPair($debitAccount, $creditAccount, $sourceType, $sourceId, $entryDate, $description, $amount);
    }

    /**
     * Posting jurnal majemuk (lebih dari dua baris), misalnya setor PPN:
     * Dr PPN Keluaran, Cr PPN Masukan, Cr Kas/Bank. Setiap baris berisi
     * [alias akun di config atau kode COA, debit, kredit, uraian]. Baris bernilai nol
     * dilewati. Total debit wajib sama dengan total kredit.
     */
    public function postLines(string $sourceType, string $sourceId, string $entryDate, array $lines): void
    {
        $this->assertVerifiedSource($sourceType, $sourceId);

        $lines = collect($lines)->map(fn (array $line) => [
            'alias' => $line[0],
            'debit' => $this->validateAmount((float) $line[1]),
            'credit' => $this->validateAmount((float) $line[2]),
            'description' => $line[3],
        ])->filter(fn (array $line) => $line['debit'] > 0 || $line['credit'] > 0)->values();

        if ($lines->isEmpty() || ! $this->mayPost($sourceType, $sourceId, $lines->count())) {
            return;
        }

        if (abs($lines->sum('debit') - $lines->sum('credit')) >= 0.005) {
            throw ValidationException::withMessages(['journal' => "Jurnal {$sourceType} {$sourceId} tidak seimbang."]);
        }

        foreach ($lines as $line) {
            JournalEntry::query()->create([
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'account_code' => $this->resolveAccountReference($line['alias'])->getKey(),
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'description' => $line['description'],
                'entry_date' => $entryDate,
            ]);
        }
    }

    /** Referensi akun berupa alias config (cash, bank, ppn_output, ...) atau kode COA aktif. */
    private function resolveAccountReference(string $reference): ChartOfAccount
    {
        if (config("vogile_journal.accounts.{$reference}") !== null) {
            return $this->resolveConfiguredAccount($reference);
        }

        $account = ChartOfAccount::query()->where('code', $reference)->where('status', 'active')->first();
        if (! $account) {
            throw ValidationException::withMessages(['journal' => "Akun COA {$reference} tidak ditemukan atau tidak aktif."]);
        }

        return $account;
    }

    private function resolveConfiguredAccount(string $accountAlias): ChartOfAccount
    {
        $accountName = config("vogile_journal.accounts.{$accountAlias}");
        if (! is_string($accountName) || $accountName === '') {
            throw ValidationException::withMessages([
                'journal' => "Nama akun untuk referensi {$accountAlias} belum ditetapkan di config/vogile_journal.php.",
            ]);
        }

        $accounts = ChartOfAccount::query()
            ->where('name', $accountName)
            ->where('status', 'active')
            ->limit(2)
            ->get();

        if ($accounts->count() !== 1) {
            throw ValidationException::withMessages([
                'journal' => "Akun COA '{$accountName}' tidak ditemukan, tidak aktif, atau memiliki nama ganda. Periksa Master COA dan config/vogile_journal.php.",
            ]);
        }

        return $accounts->first();
    }


    /** Jurnal hanya boleh dibentuk jika sumber transaksi sudah berstatus verified. */
    private function assertVerifiedSource(string $sourceType, string $sourceId): void
    {
        $status = match ($sourceType) {
            'purchase' => Purchase::query()->whereKey($sourceId)->value('status'),
            'sale_revenue', 'sale_hpp' => Sale::query()->whereKey($sourceId)->value('status'),
            'purchase_return' => PurchaseReturn::query()->whereKey($sourceId)->value('status'),
            'sale_return', 'sale_return_hpp' => SaleReturn::query()->whereKey($sourceId)->value('status'),
            'payable_payment' => PayablePayment::query()->whereKey($sourceId)->value('status'),
            'receivable_payment' => ReceivablePayment::query()->whereKey($sourceId)->value('status'),
            'operational_expense' => OperationalExpense::query()->whereKey($sourceId)->value('status'),
            'tax_transaction' => TaxTransaction::query()->whereKey($sourceId)->value('status'),
            default => null,
        };

        if ($status !== 'verified') {
            throw ValidationException::withMessages([
                'journal' => 'Jurnal tidak dapat dibuat karena transaksi sumber belum diverifikasi.',
            ]);
        }
    }

    private function mayPost(string $sourceType, string $sourceId, int $expectedCount = 2): bool
    {
        $existingCount = JournalEntry::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->count();

        if ($existingCount === $expectedCount) {
            return false;
        }

        if ($existingCount !== 0) {
            throw ValidationException::withMessages([
                'journal' => "Jurnal {$sourceType} {$sourceId} tidak lengkap. Periksa jurnal yang sudah ada sebelum memproses ulang.",
            ]);
        }

        return true;
    }

    private function validateAmount(float $amount): float
    {
        $amount = round($amount, 2);
        if ($amount < 0) {
            throw ValidationException::withMessages(['journal' => 'Nilai jurnal tidak boleh negatif.']);
        }

        return $amount;
    }

    private function createPair(
        ChartOfAccount $debitAccount,
        ChartOfAccount $creditAccount,
        string $sourceType,
        string $sourceId,
        string $entryDate,
        string $description,
        float $amount,
    ): void {
        if ($debitAccount->getKey() === $creditAccount->getKey()) {
            throw ValidationException::withMessages(['journal' => 'Akun debit dan kredit tidak boleh sama.']);
        }

        JournalEntry::query()->create([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'account_code' => $debitAccount->getKey(),
            'debit' => $amount,
            'credit' => 0,
            'description' => $description,
            'entry_date' => $entryDate,
        ]);

        JournalEntry::query()->create([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'account_code' => $creditAccount->getKey(),
            'debit' => 0,
            'credit' => $amount,
            'description' => $description,
            'entry_date' => $entryDate,
        ]);
    }
}
