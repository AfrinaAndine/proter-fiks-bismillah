<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\TaxTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi Pajak (PPh Badan), diinput Kepala Admin, diverifikasi Owner, lalu dijurnal.
 *
 * 1. PPh 25 (angsuran bulanan, per masa YYYY-MM):
 *      Dr PPh 25 Dibayar di Muka (aset)        | Cr Kas / Bank
 * 2. PPh Badan akhir tahun (per tahun pajak):
 *      Beban = tarif (config vogile_journal.income_tax_rate, default 22%) x laba sebelum pajak,
 *      boleh dikoreksi. PPh 25 yang sudah dibayar tahun itu dikompensasikan, sisanya PPh 29.
 *      Dr Beban Pajak Penghasilan              | Cr PPh 25 Dibayar di Muka (angsuran setahun)
 *                                               | Cr Kas / Bank (PPh 29, jika ada kekurangan)
 * Akun pajak dipilih dari Master COA yang diinput sendiri oleh pengguna.
 */
class TaxTransactionService
{
    /** Kelompok akun pajak penghasilan yang tidak ikut dihitung dalam laba sebelum pajak. */
    private const TAX_GROUPS = ['Beban Pajak Penghasilan', 'Pajak Penghasilan'];

    public function __construct(
        private readonly CodeGeneratorService $codes,
        private readonly JournalPostingService $journals,
    ) {}

    public function rate(): float
    {
        return (float) config('vogile_journal.income_tax_rate', 22);
    }

    /** Laba sebelum pajak 1 Januari - 31 Desember tahun pajak, dari jurnal umum. */
    public function profitBeforeTax(int $year): float
    {
        $rows = JournalEntry::query()
            ->join('chart_of_accounts', 'chart_of_accounts.code', '=', 'journal_entries.account_code')
            ->whereIn('chart_of_accounts.category', ['Pendapatan', 'Kontra Pendapatan', 'Beban'])
            ->where(fn ($query) => $query->whereNull('chart_of_accounts.account_group')->orWhereNotIn('chart_of_accounts.account_group', self::TAX_GROUPS))
            ->whereDate('journal_entries.entry_date', '>=', "{$year}-01-01")
            ->whereDate('journal_entries.entry_date', '<=', "{$year}-12-31")
            ->groupBy('chart_of_accounts.category')
            ->selectRaw('chart_of_accounts.category as category, COALESCE(SUM(journal_entries.debit), 0) as debit, COALESCE(SUM(journal_entries.credit), 0) as credit')
            ->get()->keyBy('category');

        $net = fn (string $category) => (float) ($rows[$category]->credit ?? 0) - (float) ($rows[$category]->debit ?? 0);

        // Pendapatan (kredit) dikurangi kontra pendapatan dan beban (debit).
        return round($net('Pendapatan') + $net('Kontra Pendapatan') + $net('Beban'), 2);
    }

    /** Nominal usulan beban PPh Badan: tarif x laba sebelum pajak (0 jika rugi). */
    public function suggestedAmount(int $year): float
    {
        return round(max($this->profitBeforeTax($year), 0) * $this->rate() / 100, 2);
    }

    /** PPh 25 tahun pajak tertentu. */
    private function pph25Query(int $year, array $statuses)
    {
        return TaxTransaction::query()->where('transaction_type', TaxTransaction::TYPE_PPH25)
            ->where('tax_period', 'like', $year.'-%')->whereIn('status', $statuses);
    }

    /** Total PPh 25 terverifikasi dalam tahun pajak. */
    public function pph25Paid(int $year): float
    {
        return round((float) $this->pph25Query($year, ['verified'])->sum('amount'), 2);
    }

    public function pph25PendingCount(int $year): int
    {
        return $this->pph25Query($year, ['pending'])->count();
    }

    /** Akun beban pajak penghasilan (Kategori Beban, Kelompok Akun "Beban Pajak Penghasilan"). */
    public function expenseAccounts(): Collection
    {
        return ChartOfAccount::query()->where('status', 'active')->where('category', 'Beban')
            ->whereIn('account_group', self::TAX_GROUPS)->orderBy('code')->get();
    }

    /**
     * Akun aset untuk PPh 25 Dibayar di Muka: Kategori Aset yang nama atau kelompoknya
     * memuat "PPh" (misalnya "PPh 25 Dibayar di Muka"), supaya tidak tertukar dengan
     * Persediaan/Piutang/PPN Masukan.
     */
    public function prepaidAccounts(): Collection
    {
        return ChartOfAccount::query()->where('status', 'active')->orderBy('code')->get()
            ->filter(fn (ChartOfAccount $account) => strtolower(trim((string) $account->category)) === 'aset'
                && str_contains(strtolower($account->name.' '.$account->account_group), 'pph'))
            ->values();
    }

    public function create(array $data, User $actor): TaxTransaction
    {
        return DB::transaction(fn (): TaxTransaction => $data['transaction_type'] === TaxTransaction::TYPE_PPH25
            ? $this->createPph25($data, $actor)
            : $this->createYearEnd($data, $actor));
    }

    private function createPph25(array $data, User $actor): TaxTransaction
    {
        $period = (string) $data['tax_month'];
        $year = (int) substr($period, 0, 4);

        if (TaxTransaction::query()->where('transaction_type', TaxTransaction::TYPE_PPH25)->where('tax_period', $period)->whereIn('status', ['pending', 'verified'])->exists()) {
            throw ValidationException::withMessages(['tax_month' => "PPh 25 masa {$period} sudah dicatat atau masih menunggu verifikasi."]);
        }
        if ($this->yearEndExists($year)) {
            throw ValidationException::withMessages(['tax_month' => "PPh Badan akhir tahun {$year} sudah dicatat, jadi PPh 25 tahun itu tidak bisa ditambah lagi."]);
        }

        $prepaid = $this->prepaidAccounts()->firstWhere('code', $data['prepaid_account_code'] ?? null);
        if (! $prepaid) {
            throw ValidationException::withMessages(['prepaid_account_code' => 'Pilih akun PPh 25 Dibayar di Muka (Kategori Aset) yang aktif di Master COA.']);
        }
        $credit = $this->cashAccount($data['settlement']);

        return $this->store($data, $actor, [
            'transaction_type' => TaxTransaction::TYPE_PPH25,
            'tax_period' => $period,
            'debit_account_code' => $prepaid->code,
            'credit_account_code' => $credit->code,
            'prepaid_account_code' => $prepaid->code,
            'prepaid_amount' => null,
        ]);
    }

    private function createYearEnd(array $data, User $actor): TaxTransaction
    {
        $year = (int) $data['tax_year'];
        if ($this->yearEndExists($year)) {
            throw ValidationException::withMessages(['tax_year' => "PPh Badan akhir tahun {$year} sudah dicatat atau masih menunggu verifikasi."]);
        }
        if ($this->pph25PendingCount($year) > 0) {
            throw ValidationException::withMessages(['tax_year' => "Masih ada PPh 25 tahun {$year} yang menunggu verifikasi Owner. Selesaikan dulu supaya angsurannya ikut dikompensasikan."]);
        }

        $debit = $this->expenseAccounts()->firstWhere('code', $data['debit_account_code'] ?? null);
        if (! $debit) {
            throw ValidationException::withMessages(['debit_account_code' => 'Pilih akun beban pajak penghasilan yang aktif di Master COA (Kategori Beban, Kelompok Akun "Beban Pajak Penghasilan").']);
        }

        $amount = round((float) $data['amount'], 2);
        $paid = $this->pph25Paid($year);
        $prepaidCode = null;
        if ($paid > 0) {
            $codes = $this->pph25Query($year, ['verified'])->distinct()->pluck('debit_account_code');
            if ($codes->count() > 1) {
                throw ValidationException::withMessages(['tax_year' => "PPh 25 tahun {$year} memakai lebih dari satu akun aset. Gunakan satu akun PPh 25 Dibayar di Muka."]);
            }
            $prepaidCode = $codes->first();
        }
        // Angsuran yang dikompensasikan tidak boleh melebihi beban; sisa lebih bayar tetap sebagai aset.
        $applied = round(min($paid, $amount), 2);

        return $this->store($data, $actor, [
            'transaction_type' => TaxTransaction::TYPE_INCOME_TAX,
            'tax_period' => (string) $year,
            'profit_before_tax' => $this->profitBeforeTax($year),
            'tax_rate' => $this->rate(),
            'debit_account_code' => $debit->code,
            'credit_account_code' => $this->cashAccount($data['settlement'])->code,
            'prepaid_account_code' => $applied > 0 ? $prepaidCode : null,
            'prepaid_amount' => $applied > 0 ? $applied : null,
        ]);
    }

    private function store(array $data, User $actor, array $attributes): TaxTransaction
    {
        return TaxTransaction::query()->create($attributes + [
            'id' => $this->codes->next('tax_transaction'),
            'transaction_date' => $data['transaction_date'],
            'payment_method' => $data['settlement'],
            'amount' => round((float) $data['amount'], 2),
            'reference_number' => $data['reference_number'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => 'pending',
            'created_by' => $actor->getKey(),
        ]);
    }

    private function yearEndExists(int $year): bool
    {
        return TaxTransaction::query()->where('transaction_type', TaxTransaction::TYPE_INCOME_TAX)
            ->where('tax_period', (string) $year)->whereIn('status', ['pending', 'verified'])->exists();
    }

    /** Dipanggil VerificationService setelah status diubah menjadi verified. */
    public function post(TaxTransaction $tax): void
    {
        $date = $tax->transaction_date->toDateString();
        $amount = (float) $tax->amount;

        if ($tax->isPph25()) {
            $label = 'PPh 25 masa '.$tax->tax_period.' '.$tax->getKey();
            $this->journals->postLines('tax_transaction', $tax->getKey(), $date, [
                [(string) $tax->debit_account_code, $amount, 0, $label],
                [(string) $tax->credit_account_code, 0, $amount, $label],
            ]);

            return;
        }

        $label = 'PPh Badan tahun '.$tax->tax_period.' '.$tax->getKey();
        $prepaid = (float) ($tax->prepaid_amount ?? 0);
        $lines = [[(string) $tax->debit_account_code, $amount, 0, $label]];
        if ($prepaid > 0 && $tax->prepaid_account_code) {
            $lines[] = [(string) $tax->prepaid_account_code, 0, $prepaid, 'Kompensasi PPh 25 tahun '.$tax->tax_period];
        }
        $lines[] = [(string) $tax->credit_account_code, 0, $tax->cashAmount(), 'Setor PPh 29 tahun '.$tax->tax_period];
        $this->journals->postLines('tax_transaction', $tax->getKey(), $date, $lines);
    }

    /** Akun Kas / Bank untuk pembayaran. */
    private function cashAccount(string $alias): ChartOfAccount
    {
        $name = config("vogile_journal.accounts.{$alias}");
        $account = ChartOfAccount::query()->where('name', $name)->where('status', 'active')->first();
        if (! $account) {
            throw ValidationException::withMessages(['settlement' => "Akun {$name} belum tersedia atau tidak aktif di Master COA."]);
        }

        return $account;
    }
}
