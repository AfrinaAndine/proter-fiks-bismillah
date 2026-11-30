<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ItemTaxService
{
    /**
     * @param  Collection<int, array|Model>  $lines baris dengan subtotal dan tax_rate
     * @return array{lines: Collection, subtotal: float, net_total: float, taxable_amount: float, non_taxable_amount: float, tax_rate: float, tax_amount: float, total: float}
     */
    public function calculate(Collection $lines, float $netTotal): array
    {
        $lines = $lines->values()->map(function ($line): array {
            $line = $line instanceof Model ? $line->toArray() : (array) $line;
            $taxRate = round(max(0, min(100, (float) ($line['tax_rate'] ?? 0))), 2);

            return [
                ...$line,
                'is_taxable' => $taxRate > 0,
                'tax_rate' => $taxRate,
                'net_amount' => 0.0,
                'tax_amount' => 0.0,
            ];
        });

        $subtotal = round((float) $lines->sum('subtotal'), 2);
        $netTotal = round(max(0, $netTotal), 2);
        $factor = $subtotal > 0 ? $netTotal / $subtotal : 0.0;
        $positiveIndexes = $lines->filter(fn (array $line): bool => (float) $line['subtotal'] > 0)->keys();
        $lines = $lines->all();

        $allocatedNet = 0.0;
        foreach ($positiveIndexes as $position => $index) {
            $net = $position === $positiveIndexes->count() - 1
                ? round($netTotal - $allocatedNet, 2)
                : round((float) $lines[$index]['subtotal'] * $factor, 2);
            $allocatedNet += $net;
            $lines[$index]['net_amount'] = $net;
        }

        foreach ($lines as &$line) {
            $line['tax_amount'] = round($line['net_amount'] * $line['tax_rate'] / 100, 2);
        }
        unset($line);

        $calculatedLines = collect($lines);
        $taxableAmount = round((float) $calculatedLines->where('tax_rate', '>', 0)->sum('net_amount'), 2);
        $taxAmount = round((float) $calculatedLines->sum('tax_amount'), 2);
        $rates = $calculatedLines->where('tax_rate', '>', 0)->pluck('tax_rate')->unique();

        return [
            'lines' => $calculatedLines,
            'subtotal' => $subtotal,
            'net_total' => $netTotal,
            'taxable_amount' => $taxableAmount,
            'non_taxable_amount' => round($netTotal - $taxableAmount, 2),
            'tax_rate' => $rates->count() === 1 ? (float) $rates->first() : 0.0,
            'tax_amount' => $taxAmount,
            'total' => round($netTotal + $taxAmount, 2),
        ];
    }
}
