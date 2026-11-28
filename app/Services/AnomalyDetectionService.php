<?php

namespace App\Services;

use App\Models\OperationalExpense;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Support\Collection;

/**
 * Penyaringan anomali awal berbasis Interquartile Range (IQR).
 * Hasil hanya merupakan indikasi statistik untuk ditinjau Owner, bukan bukti fraud.
 */
class AnomalyDetectionService
{
    private const MINIMUM_SAMPLE = 5;

    public function detect(): array
    {
        $groups = [
            'Pembelian' => Purchase::query()->with('creator')->where('status', 'verified')->get()
                ->map(fn (Purchase $row) => $this->mapRow($row->invoice_number, $row->transaction_date, $row->total, $row->creator?->name)),
            'Penjualan' => Sale::query()->with('creator')->where('status', 'verified')->get()
                ->map(fn (Sale $row) => $this->mapRow((string) $row->getKey(), $row->transaction_date, $row->total, $row->creator?->name)),
            'Beban Operasional' => OperationalExpense::query()->with('creator')->where('status', 'recorded')->get()
                ->map(fn (OperationalExpense $row) => $this->mapRow((string) $row->getKey(), $row->transaction_date, $row->total, $row->creator?->name)),
        ];

        $anomalies = collect();
        $baselines = [];

        foreach ($groups as $type => $rows) {
            $values = $rows->pluck('amount')->map(fn ($value) => (float) $value)->sort()->values();
            if ($values->count() < self::MINIMUM_SAMPLE) {
                $baselines[$type] = [
                    'sample_count' => $values->count(),
                    'ready' => false,
                    'message' => 'Belum cukup data historis untuk membentuk batas pembanding (minimal 5 transaksi).',
                ];
                continue;
            }

            $q1 = $this->quantile($values, 0.25);
            $q3 = $this->quantile($values, 0.75);
            $upperFence = $q3 + (1.5 * ($q3 - $q1));

            $baselines[$type] = [
                'sample_count' => $values->count(),
                'ready' => true,
                'q1' => $q1,
                'q3' => $q3,
                'upper_fence' => $upperFence,
                'method' => 'Q3 + 1,5 × IQR',
            ];

            foreach ($rows as $row) {
                if ($row['amount'] > $upperFence) {
                    $anomalies->push($row + [
                        'type' => $type,
                        'upper_fence' => $upperFence,
                        'deviation' => $row['amount'] - $upperFence,
                    ]);
                }
            }
        }

        return [
            'anomalies' => $anomalies->sortByDesc('amount')->values(),
            'baselines' => $baselines,
            'method' => 'Interquartile Range (IQR)',
            'minimum_sample' => self::MINIMUM_SAMPLE,
        ];
    }

    private function mapRow(string $reference, $date, $amount, ?string $creator): array
    {
        return [
            'reference' => $reference,
            'date' => $date,
            'amount' => (float) $amount,
            'creator' => $creator ?? 'Pengguna tidak tersedia',
        ];
    }

    private function quantile(Collection $sortedValues, float $quantile): float
    {
        $count = $sortedValues->count();
        $position = ($count - 1) * $quantile;
        $lowerIndex = (int) floor($position);
        $upperIndex = (int) ceil($position);
        $lower = (float) $sortedValues->get($lowerIndex);
        $upper = (float) $sortedValues->get($upperIndex);
        $fraction = $position - $lowerIndex;

        return $lower + (($upper - $lower) * $fraction);
    }
}
