<?php

namespace App\Services;

use App\Models\OperationalExpense;
use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Engine audit forensik read-only. Seluruh temuan dihitung dari query ke
 * tabel transaksi; tidak ada saldo jurnal, stok FIFO, atau status yang diubah.
 */
class FraudDetectionService
{
    private const RULE_LABELS = [
        'SOD_SELF_APPROVAL' => 'Pelanggaran pemisahan tugas (self-approval)',
        'AMOUNT_ZSCORE' => 'Lonjakan nominal transaksi (outlier statistik)',
        'RETURN_RATIO_HIGH' => 'Rasio retur tinggi terhadap faktur asal',
        'RETURN_TOO_FAST' => 'Retur diajukan terlalu cepat setelah verifikasi',
        'DUPLICATE_DOCUMENT' => 'Duplikasi dokumen bukti transaksi',
        'DUPLICATE_TRANSACTION' => 'Transaksi identik berulang',
        'SALE_BELOW_COST' => 'Harga jual di bawah harga pokok (HPP)',
        'SALE_DISCOUNT_EXCESSIVE' => 'Diskon penjualan melebihi 20%',
        'OFF_HOURS_ACTIVITY' => 'Aktivitas di luar jam operasional',
        'MISSING_RECEIPT' => 'Pembelian terverifikasi tanpa bukti fisik',
    ];

    private const SEVERITY_LABELS = [
        'critical' => 'Kritis',
        'high' => 'Tinggi',
        'medium' => 'Sedang',
        'low' => 'Rendah',
    ];

    private const RETURN_RATIO_THRESHOLD = 0.30;

    private const FAST_RETURN_MINUTES = 60;

    private const DISCOUNT_THRESHOLD = 0.20;

    public function detect(Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();
        $users = User::query()->pluck('name', 'id');

        $scanned = 0;
        foreach ($this->sources() as $source) {
            $scanned += $source['class']::query()
                ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
                ->count();
        }

        $anomalies = array_merge(
            $this->detectSelfApproval($from, $to, $users),
            $this->detectAmountOutliers($from, $to, $users),
            $this->detectReturnAnomalies($from, $to, $users),
            $this->detectDuplicateDocuments($from, $to, $users),
            $this->detectDuplicateTransactions($from, $to, $users),
            $this->detectSalePricingAnomalies($from, $to, $users),
            $this->detectOffHoursActivity($from, $to, $users),
            $this->detectMissingReceipts($from, $to, $users),
        );

        usort($anomalies, function (array $a, array $b): int {
            return [$this->severityRank($b['severity']), $b['risk_score'], $b['transaction_date']]
                <=> [$this->severityRank($a['severity']), $a['risk_score'], $a['transaction_date']];
        });

        $metrics = $this->buildMetrics($anomalies, $scanned, $from, $to);

        return [
            'anomalies' => $anomalies,
            'metrics' => $metrics,
            'period' => ['start' => $from, 'end' => $to],
        ];
    }

    /**
     * Analisis naratif dengan Gemini. Selalu mengembalikan struktur yang valid;
     * kegagalan API/kunci/kuota dialihkan ke analisis deterministik.
     */
    public function analyzeWithAi(array $anomalies, array $summaryMetrics): array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));

        if ($apiKey === '') {
            return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'GEMINI_API_KEY belum diatur; analisis memakai aturan deterministik.');
        }

        $model = $this->normalizeModel((string) config('services.gemini.model', 'gemini-3-flash-preview'));
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            $model,
            rawurlencode($apiKey),
        );

        $payload = [
            'contents' => [[
                'parts' => [['text' => $this->buildAnalysisPrompt($anomalies, $summaryMetrics)]],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.2,
            ],
        ];

        try {
            $response = Http::withHeaders(['Accept' => 'application/json'])
                ->timeout(45)
                ->post($url, $payload);

            if ($response->failed()) {
                Log::warning('Anomaly Gemini request failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'Layanan Gemini mengembalikan status '.$response->status().'; analisis memakai aturan deterministik.');
            }

            $parsed = $this->decodeAnalysis($response->json());

            if ($parsed === null) {
                return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'Respons Gemini tidak dapat dibaca sebagai JSON; analisis memakai aturan deterministik.');
            }

            $patterns = $this->normalizeTextList($parsed['top_patterns'] ?? [], 4);
            $actions = $this->normalizeTextList($parsed['recommended_actions'] ?? [], 4);
            $summary = trim((string) ($parsed['executive_summary'] ?? ''));

            if ($summary === '') {
                return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'Ringkasan Gemini kosong; analisis memakai aturan deterministik.');
            }

            if (count($patterns) < 2) {
                $patterns = array_slice(array_values(array_unique(array_merge($patterns, $this->patternHighlights($anomalies)))), 0, 4);
            }

            if (count($actions) < 3) {
                $actions = array_slice(array_values(array_unique(array_merge($actions, $this->recommendedActions($anomalies)))), 0, 4);
            }

            return [
                'executive_summary' => $summary,
                'top_patterns' => $patterns,
                'recommended_actions' => $actions,
                'source' => 'gemini',
                'note' => null,
            ];
        } catch (ConnectionException $exception) {
            Log::warning('Anomaly Gemini connection failed', ['message' => $exception->getMessage()]);

            return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'Koneksi ke Gemini gagal atau melewati batas waktu; analisis memakai aturan deterministik.');
        } catch (Throwable $exception) {
            Log::warning('Anomaly Gemini analysis failed', ['message' => $exception->getMessage()]);

            return $this->deterministicAnalysis($anomalies, $summaryMetrics, 'Analisis Gemini tidak tersedia; analisis memakai aturan deterministik.');
        }
    }

    public function deterministicAnalysis(array $anomalies, array $summaryMetrics, ?string $note = null): array
    {
        return [
            'executive_summary' => $this->deterministicSummary($anomalies, $summaryMetrics),
            'top_patterns' => $this->patternHighlights($anomalies),
            'recommended_actions' => $this->recommendedActions($anomalies),
            'source' => 'deterministic',
            'note' => $note,
        ];
    }

    /** @return array<int, array{class: class-string, label: string, category: string, reference: callable}> */
    private function sources(): array
    {
        return [
            ['class' => Purchase::class, 'label' => 'Pembelian', 'category' => 'Pembelian', 'reference' => static fn (Purchase $row): string => (string) $row->invoice_number],
            ['class' => PurchaseReturn::class, 'label' => 'Retur Pembelian', 'category' => 'Pembelian', 'reference' => static fn (PurchaseReturn $row): string => (string) $row->return_number],
            ['class' => PayablePayment::class, 'label' => 'Pembayaran Hutang', 'category' => 'Kas & Beban', 'reference' => static fn (PayablePayment $row): string => (string) $row->payment_number],
            ['class' => Sale::class, 'label' => 'Penjualan', 'category' => 'Penjualan', 'reference' => static fn (Sale $row): string => (string) ($row->receipt_number ?: $row->id)],
            ['class' => SaleReturn::class, 'label' => 'Retur Penjualan', 'category' => 'Penjualan', 'reference' => static fn (SaleReturn $row): string => (string) $row->return_number],
            ['class' => ReceivablePayment::class, 'label' => 'Pembayaran Piutang', 'category' => 'Kas & Beban', 'reference' => static fn (ReceivablePayment $row): string => (string) $row->payment_number],
            ['class' => OperationalExpense::class, 'label' => 'Beban Operasional', 'category' => 'Kas & Beban', 'reference' => static fn (OperationalExpense $row): string => (string) $row->getKey()],
        ];
    }

    private function detectSelfApproval(string $from, string $to, Collection $users): array
    {
        $findings = [];

        foreach ($this->sources() as $source) {
            $rows = $source['class']::query()
                ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
                ->whereNotNull('created_by')
                ->whereNotNull('reviewed_by')
                ->whereColumn('created_by', 'reviewed_by')
                ->get();

            foreach ($rows as $row) {
                $actor = $users->get($row->created_by) ?? 'Pengguna #'.$row->created_by;
                $reference = ($source['reference'])($row);

                $findings[] = $this->finding(
                    'SOD_SELF_APPROVAL',
                    'Pengendalian Internal',
                    $source['label'],
                    'critical',
                    95,
                    $reference,
                    $row->transaction_date,
                    $actor,
                    (float) $row->total,
                    "Transaksi {$reference} dibuat dan diverifikasi oleh pengguna yang sama ({$actor}). Tidak ada pemisahan tugas antara pencatat dan penyetuju sehingga peluang manipulasi meningkat.",
                    [
                        'Modul: '.$source['label'],
                        'Status: '.$row->status,
                        'Dibuat: '.$this->formatMoment($row->created_at).' oleh '.$actor,
                        'Diverifikasi: '.$this->formatMoment($row->reviewed_at).' oleh '.$actor,
                        'Nominal: '.$this->rupiah((float) $row->total),
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectAmountOutliers(string $from, string $to, Collection $users): array
    {
        $modules = [
            ['class' => Purchase::class, 'label' => 'Pembelian', 'category' => 'Pembelian', 'reference' => static fn (Purchase $row): string => (string) $row->invoice_number],
            ['class' => Sale::class, 'label' => 'Penjualan', 'category' => 'Penjualan', 'reference' => static fn (Sale $row): string => (string) ($row->receipt_number ?: $row->id)],
            ['class' => OperationalExpense::class, 'label' => 'Beban Operasional', 'category' => 'Kas & Beban', 'reference' => static fn (OperationalExpense $row): string => (string) $row->getKey()],
        ];

        $findings = [];

        foreach ($modules as $module) {
            $values = $module['class']::query()->pluck('total')
                ->map(fn ($value): float => (float) $value)
                ->sort()
                ->values();

            if ($values->count() < 3) {
                continue;
            }

            if ($values->count() >= 5) {
                $mean = $values->avg();
                $variance = $values->reduce(fn (float $carry, float $value): float => $carry + (($value - $mean) ** 2), 0.0) / ($values->count() - 1);
                $stdDev = sqrt($variance);
                $threshold = $mean + (2 * $stdDev);
                $method = 'rata-rata + 2× standar deviasi';
                $baselineText = $this->rupiah($mean);
            } else {
                $median = $values->median();
                $threshold = $median * 2.5;
                $stdDev = null;
                $mean = null;
                $method = '2,5× median (sampel historis terbatas)';
                $baselineText = $this->rupiah($median);
            }

            if ($threshold <= 0) {
                continue;
            }

            $rows = $module['class']::query()->whereBetween('transaction_date', [$from, $to.' 23:59:59'])->get();

            foreach ($rows as $row) {
                $total = (float) $row->total;

                if ($total <= $threshold) {
                    continue;
                }

                $zScore = $stdDev !== null && $stdDev > 0 ? round(($total - $mean) / $stdDev, 2) : null;
                $severity = $zScore !== null && $zScore >= 3 ? 'critical' : 'high';
                $reference = ($module['reference'])($row);
                $abovePercent = $mean !== null && $mean > 0 ? round((($total - $mean) / $mean) * 100, 1) : null;

                $description = "Nilai transaksi {$reference} sebesar {$this->rupiah($total)} jauh di atas pola historis modul {$module['label']} (baseline {$baselineText}, ambang {$this->rupiah($threshold)}".($abovePercent !== null ? ", selisih {$abovePercent}% di atas rata-rata" : '').', metode '.$method.').';

                $findings[] = $this->finding(
                    'AMOUNT_ZSCORE',
                    $module['category'],
                    $module['label'],
                    $severity,
                    $severity === 'critical' ? 90 : 80,
                    $reference,
                    $row->transaction_date,
                    $this->actorName($users, $row->created_by),
                    $total,
                    $description,
                    [
                        'Jumlah sampel historis: '.$values->count(),
                        'Baseline: '.$baselineText,
                        'Ambang deteksi: '.$this->rupiah($threshold),
                        'Metode: '.$method,
                        'Z-score: '.($zScore ?? 'tidak dihitung (sampel kecil)'),
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectReturnAnomalies(string $from, string $to, Collection $users): array
    {
        $findings = [];

        $purchases = Purchase::query()->with('returns')->whereBetween('transaction_date', [$from, $to.' 23:59:59'])->get();

        foreach ($purchases as $purchase) {
            $returns = $purchase->returns->whereIn('status', ['pending', 'verified']);
            $purchaseTotal = (float) $purchase->total;
            $returnedTotal = (float) $returns->sum('total');
            $ratio = $purchaseTotal > 0 ? $returnedTotal / $purchaseTotal : 0.0;

            if ($ratio > self::RETURN_RATIO_THRESHOLD) {
                $percentage = round($ratio * 100, 1);
                $reference = (string) $purchase->invoice_number;

                $findings[] = $this->finding(
                    'RETURN_RATIO_HIGH',
                    'Pembelian',
                    'Pembelian',
                    $ratio >= 0.5 ? 'critical' : 'high',
                    $ratio >= 0.5 ? 90 : 78,
                    $reference,
                    $purchase->transaction_date,
                    $this->actorName($users, $purchase->created_by),
                    $returnedTotal,
                    "Pembelian {$reference} senilai {$this->rupiah($purchaseTotal)} diretur {$this->rupiah($returnedTotal)} ({$percentage}%), melebihi ambang 30% dari faktur asal. Rasio retur tinggi dapat menandakan retur fiktif atau pengembalian dana yang tidak wajar.",
                    [
                        'Jumlah dokumen retur: '.$returns->count(),
                        'Nomor retur: '.$returns->pluck('return_number')->implode(', '),
                        'Nilai faktur: '.$this->rupiah($purchaseTotal),
                        'Nilai retur: '.$this->rupiah($returnedTotal),
                        'Rasio: '.$percentage.'%',
                    ],
                );
            }

            foreach ($returns as $return) {
                $minutes = $this->minutesAfterReview($purchase->reviewed_at, $return->created_at);
                if ($minutes === null || $minutes >= self::FAST_RETURN_MINUTES) {
                    continue;
                }

                $findings[] = $this->finding(
                    'RETURN_TOO_FAST',
                    'Pembelian',
                    'Retur Pembelian',
                    'critical',
                    88,
                    (string) $return->return_number,
                    $return->transaction_date,
                    $this->actorName($users, $return->created_by),
                    (float) $return->total,
                    "Retur {$return->return_number} diajukan hanya {$minutes} menit setelah faktur {$purchase->invoice_number} diverifikasi. Retur secepat ini berisiko tinggi merupakan retur fiktif untuk mengeluarkan kas/stok.",
                    [
                        'Faktur asal: '.$purchase->invoice_number,
                        'Waktu verifikasi faktur: '.$this->formatMoment($purchase->reviewed_at),
                        'Waktu pengajuan retur: '.$this->formatMoment($return->created_at),
                        'Selisih: '.$minutes.' menit',
                    ],
                );
            }
        }

        $sales = Sale::query()->with('returns')->whereBetween('transaction_date', [$from, $to.' 23:59:59'])->get();

        foreach ($sales as $sale) {
            $returns = $sale->returns->whereIn('status', ['pending', 'verified']);
            $saleTotal = (float) $sale->total;
            $returnedTotal = (float) $returns->sum('total');
            $ratio = $saleTotal > 0 ? $returnedTotal / $saleTotal : 0.0;

            if ($ratio > self::RETURN_RATIO_THRESHOLD) {
                $percentage = round($ratio * 100, 1);
                $reference = (string) ($sale->receipt_number ?: $sale->id);

                $findings[] = $this->finding(
                    'RETURN_RATIO_HIGH',
                    'Penjualan',
                    'Penjualan',
                    $ratio >= 0.5 ? 'critical' : 'high',
                    $ratio >= 0.5 ? 90 : 78,
                    $reference,
                    $sale->transaction_date,
                    $this->actorName($users, $sale->created_by),
                    $returnedTotal,
                    "Penjualan {$reference} senilai {$this->rupiah($saleTotal)} diretur {$this->rupiah($returnedTotal)} ({$percentage}%), melebihi ambang 30% dari nilai faktur. Perlu diuji apakah retur benar-benar terkait barang yang dikirim.",
                    [
                        'Jumlah dokumen retur: '.$returns->count(),
                        'Nomor retur: '.$returns->pluck('return_number')->implode(', '),
                        'Nilai penjualan: '.$this->rupiah($saleTotal),
                        'Nilai retur: '.$this->rupiah($returnedTotal),
                        'Rasio: '.$percentage.'%',
                    ],
                );
            }

            foreach ($returns as $return) {
                $minutes = $this->minutesAfterReview($sale->reviewed_at, $return->created_at);
                if ($minutes === null || $minutes >= self::FAST_RETURN_MINUTES) {
                    continue;
                }

                $findings[] = $this->finding(
                    'RETURN_TOO_FAST',
                    'Penjualan',
                    'Retur Penjualan',
                    'critical',
                    88,
                    (string) $return->return_number,
                    $return->transaction_date,
                    $this->actorName($users, $return->created_by),
                    (float) $return->total,
                    "Retur {$return->return_number} diajukan hanya {$minutes} menit setelah penjualan ".($sale->receipt_number ?: $sale->id).' diverifikasi. Pola ini perlu diuji sebagai potensi pengembalian dana fiktif.',
                    [
                        'Faktur penjualan: '.($sale->receipt_number ?: $sale->id),
                        'Waktu verifikasi: '.$this->formatMoment($sale->reviewed_at),
                        'Waktu pengajuan retur: '.$this->formatMoment($return->created_at),
                        'Selisih: '.$minutes.' menit',
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectDuplicateDocuments(string $from, string $to, Collection $users): array
    {
        $findings = [];

        $definitions = [
            [Purchase::class, 'receipt_original_name', 'Pembelian', 'Pembelian', static fn (Purchase $row): string => (string) $row->invoice_number],
            [PurchaseReturn::class, 'return_invoice_original_name', 'Retur Pembelian', 'Pembelian', static fn (PurchaseReturn $row): string => (string) $row->return_number],
        ];

        foreach ($definitions as [$class, $column, $module, $category, $reference]) {
            $groups = $class::query()
                ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
                ->whereNotNull($column)
                ->where($column, '<>', '')
                ->get()
                ->groupBy(fn ($row): string => mb_strtolower(trim((string) $row->{$column})))
                ->filter(fn (Collection $group): bool => $group->count() > 1);

            foreach ($groups as $document => $group) {
                $references = $group->map($reference)->unique()->values();
                $amount = (float) $group->sum('total');
                $latest = $group->sortByDesc('transaction_date')->first();

                $findings[] = $this->finding(
                    'DUPLICATE_DOCUMENT',
                    $category,
                    $module,
                    'high',
                    88,
                    (string) $references->first(),
                    $latest->transaction_date,
                    $this->actorName($users, $latest->created_by),
                    $amount,
                    "Dokumen bukti \"{$document}\" dipakai pada ".$references->count().' transaksi berbeda ('.$references->implode(', ').'). Satu bukti fisik untuk beberapa klaim berpotensi double claim.',
                    [
                        'Nama dokumen: '.$document,
                        'Transaksi terkait: '.$references->implode(', '),
                        'Total nominal kelompok: '.$this->rupiah($amount),
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectDuplicateTransactions(string $from, string $to, Collection $users): array
    {
        $findings = [];

        $purchaseGroups = Purchase::query()->with('supplier')
            ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
            ->get()
            ->filter(fn (Purchase $row): bool => (float) $row->total > 0)
            ->groupBy(fn (Purchase $row): string => implode('|', [
                (string) $row->supplier_code,
                $row->transaction_date?->toDateString() ?? '',
                number_format((float) $row->total, 2, '.', ''),
            ]))
            ->filter(fn (Collection $group): bool => $group->count() > 1);

        foreach ($purchaseGroups as $group) {
            $references = $group->pluck('invoice_number')->unique()->values();
            $amount = (float) $group->sum('total');
            $latest = $group->sortByDesc('transaction_date')->first();
            $supplier = $latest->supplier?->name ?? ($latest->supplier_code ?: 'tanpa pemasok');

            $findings[] = $this->finding(
                'DUPLICATE_TRANSACTION',
                'Pembelian',
                'Pembelian',
                'high',
                82,
                (string) $references->first(),
                $latest->transaction_date,
                $this->actorName($users, $latest->created_by),
                $amount,
                "Terdapat {$references->count()} pembelian identik untuk pemasok {$supplier} pada tanggal ".$latest->transaction_date?->format('d/m/Y').' dengan nominal sama ('.$this->rupiah((float) $latest->total).'): '.$references->implode(', ').'. Transaksi ganda berpotensi menimbulkan kewajiban atau stok fiktif.',
                [
                    'Pemasok: '.$supplier,
                    'Tanggal: '.$latest->transaction_date?->format('d/m/Y'),
                    'Nominal per transaksi: '.$this->rupiah((float) $latest->total),
                    'Referensi: '.$references->implode(', '),
                ],
            );
        }

        $saleGroups = Sale::query()->with('customer')
            ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
            ->get()
            ->filter(fn (Sale $row): bool => (float) $row->total > 0)
            ->groupBy(fn (Sale $row): string => implode('|', [
                (string) $row->customer_id,
                $row->transaction_date?->toDateString() ?? '',
                number_format((float) $row->total, 2, '.', ''),
            ]))
            ->filter(fn (Collection $group): bool => $group->count() > 1);

        foreach ($saleGroups as $group) {
            $references = $group->map(fn (Sale $row): string => (string) ($row->receipt_number ?: $row->id))->unique()->values();
            $amount = (float) $group->sum('total');
            $latest = $group->sortByDesc('transaction_date')->first();
            $customer = $latest->customer?->name ?? 'pelanggan tidak tersedia';

            $findings[] = $this->finding(
                'DUPLICATE_TRANSACTION',
                'Penjualan',
                'Penjualan',
                'high',
                82,
                (string) $references->first(),
                $latest->transaction_date,
                $this->actorName($users, $latest->created_by),
                $amount,
                "Terdapat {$references->count()} penjualan identik untuk pelanggan {$customer} pada tanggal ".$latest->transaction_date?->format('d/m/Y').' dengan nominal sama ('.$this->rupiah((float) $latest->total).'): '.$references->implode(', ').'. Perlu dipastikan bukan penginputan ganda.',
                [
                    'Pelanggan: '.$customer,
                    'Tanggal: '.$latest->transaction_date?->format('d/m/Y'),
                    'Nominal per transaksi: '.$this->rupiah((float) $latest->total),
                    'Referensi: '.$references->implode(', '),
                ],
            );
        }

        return $findings;
    }

    private function detectSalePricingAnomalies(string $from, string $to, Collection $users): array
    {
        $findings = [];
        $sales = Sale::query()->with('details')->whereBetween('transaction_date', [$from, $to.' 23:59:59'])->get();

        foreach ($sales as $sale) {
            $reference = (string) ($sale->receipt_number ?: $sale->id);
            $details = $sale->details;

            $belowCost = $details->filter(function ($detail): bool {
                return $detail->unit_cost !== null
                    && (float) $detail->unit_cost > 0
                    && (float) $detail->unit_price < (float) $detail->unit_cost;
            });

            if ($belowCost->isNotEmpty()) {
                $loss = (float) $belowCost->sum(fn ($detail): float => ((float) $detail->unit_cost - (float) $detail->unit_price) * (float) $detail->quantity);
                $products = $belowCost->map(fn ($detail): string => (string) $detail->product_code)->unique()->take(4)->implode(', ');

                $findings[] = $this->finding(
                    'SALE_BELOW_COST',
                    'Penjualan',
                    'Penjualan',
                    'critical',
                    92,
                    $reference,
                    $sale->transaction_date,
                    $this->actorName($users, $sale->created_by),
                    (float) $sale->total,
                    "Terdapat {$belowCost->count()} baris penjualan dengan harga jual di bawah HPP FIFO (produk: {$products}). Estimasi kerugian {$this->rupiah($loss)}. Penjualan di bawah biaya dapat menandakan penggelapan margin atau transfer manfaat kepada pihak tertentu.",
                    [
                        'Faktur: '.$reference,
                        'Jumlah baris di bawah HPP: '.$belowCost->count(),
                        'Total estimasi kerugian: '.$this->rupiah($loss),
                        'Nilai transaksi: '.$this->rupiah((float) $sale->total),
                    ],
                );
            }

            $subtotal = (float) $details->sum('subtotal');
            $discount = (float) ($sale->sales_discount ?? 0);

            if ($subtotal > 0 && $discount > 0 && ($discount / $subtotal) > self::DISCOUNT_THRESHOLD) {
                $percentage = round(($discount / $subtotal) * 100, 1);

                $findings[] = $this->finding(
                    'SALE_DISCOUNT_EXCESSIVE',
                    'Penjualan',
                    'Penjualan',
                    $percentage >= 35 ? 'critical' : 'high',
                    $percentage >= 35 ? 88 : 76,
                    $reference,
                    $sale->transaction_date,
                    $this->actorName($users, $sale->created_by),
                    (float) $sale->total,
                    "Diskon penjualan {$this->rupiah($discount)} ({$percentage}% dari subtotal {$this->rupiah($subtotal)}) melebihi batas kewajaran 20%. Diskon besar perlu diuji otorisasinya untuk mencegah pengurangan pendapatan yang tidak sah.",
                    [
                        'Faktur: '.$reference,
                        'Subtotal barang: '.$this->rupiah($subtotal),
                        'Diskon: '.$this->rupiah($discount),
                        'Persentase: '.$percentage.'%',
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectOffHoursActivity(string $from, string $to, Collection $users): array
    {
        $findings = [];

        foreach ($this->sources() as $source) {
            $rows = $source['class']::query()->whereBetween('transaction_date', [$from, $to.' 23:59:59'])->get();

            foreach ($rows as $row) {
                $events = [];
                $createdAt = $this->carbonOrNull($row->created_at);
                $reviewedAt = $this->carbonOrNull($row->reviewed_at);

                if ($createdAt !== null && $this->isOffHours($createdAt)) {
                    $events[] = 'pencatatan pada '.$createdAt->format('d/m/Y H:i');
                }

                if ($reviewedAt !== null && $this->isOffHours($reviewedAt)) {
                    $events[] = 'verifikasi pada '.$row->reviewed_at->format('d/m/Y H:i');
                }

                if ($events === []) {
                    continue;
                }

                $reference = ($source['reference'])($row);

                $findings[] = $this->finding(
                    'OFF_HOURS_ACTIVITY',
                    'Pengendalian Internal',
                    $source['label'],
                    'medium',
                    55,
                    $reference,
                    $row->transaction_date,
                    $this->actorName($users, $row->created_by),
                    (float) $row->total,
                    "Transaksi {$reference} memiliki aktivitas di luar jam operasional (22:00–05:59): ".implode(' dan ', $events).'. Akses transaksi pada jam tidak wajar perlu ditinjau untuk memastikan tidak ada penyalahgunaan kewenangan.',
                    [
                        'Modul: '.$source['label'],
                        'Status: '.$row->status,
                        'Dibuat: '.$this->formatMoment($row->created_at),
                        'Diverifikasi: '.$this->formatMoment($row->reviewed_at),
                    ],
                );
            }
        }

        return $findings;
    }

    private function detectMissingReceipts(string $from, string $to, Collection $users): array
    {
        $findings = [];

        $purchases = Purchase::query()
            ->where('status', 'verified')
            ->whereNull('receipt_path')
            ->whereBetween('transaction_date', [$from, $to.' 23:59:59'])
            ->get();

        foreach ($purchases as $purchase) {
            $reference = (string) $purchase->invoice_number;

            $findings[] = $this->finding(
                'MISSING_RECEIPT',
                'Pengendalian Internal',
                'Pembelian',
                'high',
                80,
                $reference,
                $purchase->transaction_date,
                $this->actorName($users, $purchase->created_by),
                (float) $purchase->total,
                "Pembelian {$reference} senilai {$this->rupiah((float) $purchase->total)} sudah berstatus verified tetapi tidak memiliki dokumen struk/faktur pendukung (receipt_path kosong). Pembayaran tanpa bukti fisik meningkatkan risiko pengeluaran fiktif.",
                [
                    'Status: '.$purchase->status,
                    'Tanggal verifikasi: '.$this->formatMoment($purchase->reviewed_at),
                    'Dokumen: tidak terlampir',
                    'Nominal: '.$this->rupiah((float) $purchase->total),
                ],
            );
        }

        return $findings;
    }

    private function buildMetrics(array $anomalies, int $scanned, string $from, string $to): array
    {
        $collection = collect($anomalies);
        $counts = $collection->countBy('severity');

        $riskyAmount = (float) $collection
            ->groupBy('reference_number')
            ->sum(fn (Collection $group): float => (float) $group->max('amount'));

        $critical = (int) $counts->get('critical', 0);
        $high = (int) $counts->get('high', 0);
        $medium = (int) $counts->get('medium', 0);
        $low = (int) $counts->get('low', 0);

        $riskScore = 0;
        if ($collection->isNotEmpty()) {
            $averageRisk = (float) $collection->avg('risk_score');
            $riskScore = (int) round(($averageRisk * 0.4) + ($critical * 12) + ($high * 7) + ($medium * 3) + $low);
            if ($critical > 0) {
                $riskScore = max($riskScore, 70);
            }
            $riskScore = min(100, $riskScore);
        }

        return [
            'total_transactions' => $scanned,
            'total_findings' => $collection->count(),
            'critical_count' => $critical,
            'high_count' => $high,
            'medium_count' => $medium,
            'low_count' => $low,
            'risky_amount' => round($riskyAmount, 2),
            'control_violations' => $collection->where('category', 'Pengendalian Internal')->count(),
            'risk_score' => $riskScore,
            'risk_status' => $this->riskStatus($riskScore),
            'by_category' => $collection->countBy('category')->all(),
            'period_start' => $from,
            'period_end' => $to,
        ];
    }

    private function finding(
        string $ruleCode,
        string $category,
        string $module,
        string $severity,
        int $riskScore,
        string $reference,
        mixed $transactionDate,
        ?string $actor,
        float $amount,
        string $description,
        array $evidence = [],
    ): array {
        return [
            'rule_code' => $ruleCode,
            'rule_label' => self::RULE_LABELS[$ruleCode] ?? $ruleCode,
            'category' => $category,
            'module' => $module,
            'severity' => $severity,
            'severity_label' => self::SEVERITY_LABELS[$severity] ?? $severity,
            'risk_score' => max(1, min(100, $riskScore)),
            'reference_number' => $reference,
            'transaction_date' => $this->carbonOrNull($transactionDate)?->toDateString() ?? (string) $transactionDate,
            'actor_name' => $actor ?? 'Pengguna tidak tersedia',
            'amount' => round($amount, 2),
            'description' => $description,
            'evidence' => $evidence,
        ];
    }

    private function buildAnalysisPrompt(array $anomalies, array $summaryMetrics): string
    {
        $compact = array_map(fn (array $anomaly): array => [
            'rule' => $anomaly['rule_code'],
            'category' => $anomaly['category'],
            'module' => $anomaly['module'],
            'severity' => $anomaly['severity'],
            'reference' => $anomaly['reference_number'],
            'date' => $anomaly['transaction_date'],
            'actor' => $anomaly['actor_name'],
            'amount' => $anomaly['amount'],
            'description' => $anomaly['description'],
        ], array_slice($anomalies, 0, 40));

        return 'Anda adalah Senior Forensic Auditor dan pakar Sistem Informasi Akuntansi (SIA) yang meninjau indikasi kecurangan pada ERP VOGILE. '
            ."Bertindaklah objektif, ringkas, dan berbasis bukti. Jangan mengarang transaksi di luar data.\n\n"
            .'Ringkasan metrik pemindaian: '.json_encode($summaryMetrics, JSON_UNESCAPED_UNICODE)."\n\n"
            .'Daftar temuan red-flag (maksimum 40 temuan teratas): '.json_encode($compact, JSON_UNESCAPED_UNICODE)."\n\n"
            ."Balas HANYA dengan satu objek JSON valid tanpa markdown, dengan struktur:\n"
            .'{"executive_summary": string, "top_patterns": [string, string], "recommended_actions": [string, string, string]}'
            ."\n\nexecutive_summary berisi 2-3 kalimat lugas tentang kondisi pengendalian internal. "
            .'top_patterns berisi 2-4 pola risiko utama hasil kombinasi temuan. '
            .'recommended_actions berisi 3-4 langkah investigasi/audit konkret yang harus segera dilakukan Owner.';
    }

    private function decodeAnalysis(?array $payload): ?array
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);
        $text = collect(is_array($parts) ? $parts : [])
            ->pluck('text')
            ->filter(fn ($part): bool => is_string($part) && trim($part) !== '')
            ->implode("\n");

        if (trim($text) === '') {
            return null;
        }

        $text = (string) preg_replace('/^```(?:json)?\s*/i', '', trim($text));
        $text = (string) preg_replace('/\s*```$/', '', $text);

        $decoded = json_decode($text, true);

        if (! is_array($decoded) && preg_match('/\{.*\}/s', $text, $matches) === 1) {
            $decoded = json_decode($matches[0], true);
        }

        return is_array($decoded) ? $decoded : null;
    }

    /** @return array<int, string> */
    private function normalizeTextList(mixed $value, int $limit): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_slice(array_values(array_filter(array_map(
            fn ($item): ?string => is_string($item) ? trim($item) : null,
            $value,
        ), fn (?string $item): bool => $item !== null && $item !== '')), 0, $limit);
    }

    private function deterministicSummary(array $anomalies, array $metrics): string
    {
        $count = (int) ($metrics['total_findings'] ?? 0);
        $period = ($metrics['period_start'] ?? '').' s.d. '.($metrics['period_end'] ?? '');

        if ($count === 0) {
            return "Dalam periode {$period}, sistem memindai ".($metrics['total_transactions'] ?? 0).' transaksi dan tidak menemukan indikasi anomali berdasarkan aturan statistik serta pengendalian internal yang dijalankan. Skor risiko keseluruhan 0/100 (Aman). Tetap lakukan pemantauan berkala dan uji petik independen untuk memastikan pengendalian tetap berjalan.';
        }

        $category = collect($anomalies)->countBy('category')->sortDesc()->keys()->first();

        return "Dalam periode {$period}, sistem memindai ".($metrics['total_transactions'] ?? 0)." transaksi dan menemukan {$count} indikasi anomali (".($metrics['critical_count'] ?? 0).' kritis, '.($metrics['high_count'] ?? 0).' tinggi) dengan skor risiko '.($metrics['risk_score'] ?? 0).'/100 ('.($metrics['risk_status'] ?? 'Aman').'). Nilai transaksi berisiko mencapai '.$this->rupiah((float) ($metrics['risky_amount'] ?? 0)).' dan '.($metrics['control_violations'] ?? 0)." temuan tergolong pelanggaran pengendalian internal, dengan kategori terbanyak {$category}. Temuan ini merupakan indikasi berbasis aturan dan statistik yang wajib diverifikasi melalui uji audit lanjutan sebelum disimpulkan sebagai kecurangan.";
    }

    private function patternHighlights(array $anomalies): array
    {
        if ($anomalies === []) {
            return ['Tidak ada pola risiko signifikan pada periode pemindaian.'];
        }

        $patterns = collect($anomalies)
            ->groupBy('rule_code')
            ->map(function (Collection $group, string $code): array {
                return [
                    'code' => $code,
                    'label' => self::RULE_LABELS[$code] ?? $code,
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('count')
            ->take(3)
            ->map(fn (array $pattern): string => $pattern['label'].' ('.$pattern['count'].' temuan)')
            ->values()
            ->all();

        $category = collect($anomalies)->countBy('category')->sortDesc()->keys()->first();
        if ($category) {
            $patterns[] = 'Konsentrasi risiko pada kategori '.$category.'.';
        }

        return array_slice($patterns, 0, 4);
    }

    private function recommendedActions(array $anomalies): array
    {
        $codes = collect($anomalies)->pluck('rule_code')->unique()->all();
        $actions = [];

        if (in_array('SOD_SELF_APPROVAL', $codes, true)) {
            $actions[] = 'Tinjau ulang matriks kewenangan: pisahkan akun pencatat dan penyetuju, serta cabut hak verifikasi ganda.';
        }
        if (in_array('MISSING_RECEIPT', $codes, true)) {
            $actions[] = 'Minta dan verifikasi dokumen fisik untuk seluruh pembelian terverifikasi yang belum memiliki bukti, dimulai dari nominal terbesar.';
        }
        if (array_intersect($codes, ['DUPLICATE_DOCUMENT', 'DUPLICATE_TRANSACTION']) !== []) {
            $actions[] = 'Lakukan uji vouching dan konfirmasi ke pemasok/pelanggan untuk transaksi yang dokumen atau nominalnya identik.';
        }
        if (array_intersect($codes, ['SALE_BELOW_COST', 'SALE_DISCOUNT_EXCESSIVE']) !== []) {
            $actions[] = 'Audit daftar harga, kebijakan diskon, dan otorisasi potongan penjualan; bandingkan dengan HPP FIFO per transaksi.';
        }
        if (array_intersect($codes, ['RETURN_RATIO_HIGH', 'RETURN_TOO_FAST']) !== []) {
            $actions[] = 'Uji substantif retur: cocokkan dokumen retur, barang yang dikembalikan, dan pengembalian dana/stok ke pihak terkait.';
        }
        if (in_array('OFF_HOURS_ACTIVITY', $codes, true)) {
            $actions[] = 'Batasi jadwal akses transaksi dan tinjau log aktivitas pengguna pada jam di luar operasional.';
        }
        if (in_array('AMOUNT_ZSCORE', $codes, true)) {
            $actions[] = 'Minta penjelasan manajemen atas transaksi bernilai ekstrem beserta dukungan kontrak dan dokumen pendukungnya.';
        }

        $actions[] = 'Dokumentasikan hasil investigasi dalam kertas kerja audit dan tetapkan tenggat tindak lanjut untuk setiap temuan.';

        foreach ([
            'Lakukan uji petik independen atas transaksi bernilai tertinggi di luar sampel temuan.',
            'Perkuat otorisasi berjenjang serta kelengkapan dokumen bukti pada seluruh modul transaksi.',
            'Jadwalkan pemindaian ulang berkala dan pantau tren skor risiko antarperiode.',
        ] as $fallback) {
            if (count(array_unique($actions)) >= 3) {
                break;
            }

            $actions[] = $fallback;
        }

        return array_slice(array_values(array_unique($actions)), 0, 4);
    }

    private function actorName(Collection $users, mixed $userId): string
    {
        if ($userId === null) {
            return 'Pengguna tidak tersedia';
        }

        return $users->get($userId) ?? 'Pengguna #'.$userId;
    }

    private function normalizeModel(string $model): string
    {
        $normalized = preg_replace('#^models/#i', '', trim($model)) ?? '';

        return trim($normalized, '/') !== '' ? trim($normalized, '/') : 'gemini-3-flash-preview';
    }

    private function minutesAfterReview(mixed $reviewedAt, mixed $createdAt): ?int
    {
        $reviewed = $this->carbonOrNull($reviewedAt);
        $created = $this->carbonOrNull($createdAt);

        if ($reviewed === null || $created === null || $created->lessThan($reviewed)) {
            return null;
        }

        return (int) $created->diffInMinutes($reviewed);
    }

    private function isOffHours(Carbon $moment): bool
    {
        $hour = (int) $moment->format('G');

        return $hour >= 22 || $hour < 6;
    }

    private function carbonOrNull(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    private function formatMoment(mixed $moment): string
    {
        return $this->carbonOrNull($moment)?->format('d/m/Y H:i') ?? '-';
    }

    private function severityRank(string $severity): int
    {
        return ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1][$severity] ?? 0;
    }

    private function riskStatus(int $score): string
    {
        return $score >= 70 ? 'Kritis' : ($score >= 40 ? 'Waspada' : 'Aman');
    }

    private function rupiah(float $value): string
    {
        return 'Rp '.number_format($value, 2, ',', '.');
    }
}
