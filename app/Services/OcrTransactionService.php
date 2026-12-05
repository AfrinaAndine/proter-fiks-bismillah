<?php

namespace App\Services;

use App\Exceptions\OcrException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OcrTransactionService
{
    public const DOCUMENT_TYPES = ['purchase', 'purchase_return'];

    private const TIMEOUT_SECONDS = 60;

    private const PRODUCT_MATCH_THRESHOLD = 60.0;

    private const SUPPLIER_MATCH_THRESHOLD = 55.0;

    /**
     * Pindai dokumen bukti transaksi dengan Gemini Multimodal lalu lengkapi
     * hasilnya dengan pencocokan master data (supplier dan barang).
     */
    public function scan(UploadedFile $file, string $documentType, ?string $sourcePurchaseNumber = null): array
    {
        if (! in_array($documentType, self::DOCUMENT_TYPES, true)) {
            throw new OcrException('Jenis dokumen OCR tidak dikenali.', 422);
        }

        $apiKey = trim((string) config('services.gemini.api_key'));
        $model = $this->normalizeModel((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));

        if ($apiKey === '') {
            throw new OcrException(
                'Layanan OCR AI belum dikonfigurasi. Hubungi administrator untuk mengatur GEMINI_API_KEY.',
                503,
            );
        }

        $fallbacks = config('services.gemini.fallback_models', []);
        $models = collect([$model, ...(is_array($fallbacks) ? $fallbacks : [])])
            ->filter(fn ($candidate): bool => trim((string) $candidate) !== '')
            ->map(fn ($candidate): string => $this->normalizeModel((string) $candidate))
            ->unique()
            ->values()
            ->all();

        $payload = [
            'contents' => [[
                'parts' => [
                    ['text' => $this->buildPrompt($documentType)],
                    ['inline_data' => [
                        'mime_type' => $this->resolveMimeType($file),
                        'data' => base64_encode((string) file_get_contents($file->getRealPath())),
                    ]],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.1,
            ],
        ];

        $response = null;
        $lastStatus = null;
        $lastBody = null;

        foreach ($models as $attemptModel) {
            $url = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
                $attemptModel,
                rawurlencode($apiKey),
            );

            try {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                ])->timeout(self::TIMEOUT_SECONDS)->post($url, $payload);
            } catch (ConnectionException $exception) {
                Log::warning('OCR Gemini connection failed', ['message' => $exception->getMessage()]);

                throw new OcrException(
                    'Koneksi ke layanan OCR AI gagal atau melebihi batas waktu. Silakan periksa jaringan lalu coba lagi.',
                    504,
                    $exception,
                );
            }

            if (! $response->failed()) {
                break;
            }

            $lastStatus = $response->status();
            $lastBody = mb_substr($response->body(), 0, 500);

            Log::warning('OCR Gemini request failed', [
                'status' => $lastStatus,
                'model' => $attemptModel,
                'url' => $this->maskedUrl($url),
                'body' => $lastBody,
            ]);

            if (! in_array($lastStatus, [404, 429, 500, 502, 503, 504], true)) {
                break;
            }
        }

        if (! $response || $response->failed()) {
            if ($lastStatus === 503) {
                throw new OcrException(
                    'Layanan OCR AI sedang sibuk (status 503). Silakan coba beberapa saat lagi.',
                    503,
                );
            }

            if ($lastStatus === 429) {
                throw new OcrException(
                    'Kuota layanan OCR AI sedang penuh (status 429). Silakan coba beberapa saat lagi.',
                    503,
                );
            }

            throw new OcrException(
                'Layanan OCR AI tidak dapat memproses dokumen saat ini (status '.($lastStatus ?? 'tidak diketahui').'). Silakan coba beberapa saat lagi.',
                502,
            );
        }

        $extracted = $this->decodeResponse($response->json());

        return ['document_type' => $documentType] + $this->enrichPurchase($extracted, $documentType, $sourcePurchaseNumber);
    }

    private function buildPrompt(string $documentType): string
    {
        $common = 'Anda adalah asisten OCR untuk aplikasi ERP VOGILE di Indonesia. '
            .'Baca dokumen transaksi pada gambar/PDF yang dilampirkan dan ekstrak data secara akurat. '
            .'Gunakan hanya data yang terlihat pada dokumen; jangan mengarang nilai. '
            .'Jika suatu field tidak terbaca, gunakan null. '
            .'Nominal harus berupa angka tanpa pemisah ribuan dan tanpa "Rp". '
            .'Tanggal harus berformat YYYY-MM-DD. '
            .'Balas HANYA dengan satu objek JSON valid tanpa penjelasan dan tanpa blok markdown.';

        $label = $documentType === 'purchase_return' ? 'retur pembelian' : 'pembelian';

        return $common."\n\nDokumen ini adalah faktur/nota {$label}. "
            ."Ekstrak ke struktur JSON berikut:\n"
            .'{"supplier_name": string|null, "invoice_number": string|null, "transaction_date": "YYYY-MM-DD"|null, "due_date": "YYYY-MM-DD"|null, "payment_type": "cash"|"credit"|null, "tax_mode": "exclusive"|"inclusive"|"non_tax"|null, "tax_rate": number|null, "tax_amount": number|null, "shipping_cost": number|null, "purchase_discount": number|null, "total": number|null, "items": [{"product_name": string, "quantity": number|null, "unit_price": number|null, "subtotal": number|null, "is_taxable": true|false|null, "tax_rate": number|null}]}'
            ."\n\npayment_type bernilai cash bila pembayaran tunai/lunas dan credit bila tempo/kredit. "
            .'tax_mode exclusive bila PPN ditambahkan di luar harga barang, inclusive bila harga sudah termasuk PPN, '
            .'dan non_tax bila tidak ada pajak. tax_rate dan tax_rate tiap item berupa persen (contoh 1.1, 11, atau 12); isi 0 untuk Non-PPN. '
            .'items berisi semua baris barang pada dokumen. '
            .'is_taxable pada tiap item menunjukkan apakah barang itu dikenai PPN menurut dokumen: '
            .'tentukan dari kolom PPN per barang, rincian DPP/PPN di footer, atau keterangan status pajak barang; '
            .'isi false untuk barang yang berada di luar DPP kena pajak (misalnya jaminan embalase atau barang non-PPN), '
            .'dan null bila dokumen tidak memberi petunjuk apa pun. '
            .'Jangan mengasumsikan semua barang memakai tarif yang sama; baca tarif setiap barang jika tersedia.';
    }

    private function decodeResponse(?array $payload): array
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);
        $text = collect(is_array($parts) ? $parts : [])
            ->pluck('text')
            ->filter(fn ($part): bool => is_string($part) && trim($part) !== '')
            ->implode("\n");

        if (trim($text) === '') {
            $reason = data_get($payload, 'promptFeedback.blockReason')
                ?: data_get($payload, 'candidates.0.finishReason');

            Log::warning('OCR Gemini returned no text', ['reason' => $reason]);

            throw new OcrException(
                'Layanan OCR AI tidak mengembalikan hasil ekstraksi'
                .($reason ? ' ('.$reason.')' : '')
                .'. Silakan coba lagi dengan gambar yang lebih jelas.',
                422,
            );
        }

        $text = trim($text);
        $text = (string) preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = (string) preg_replace('/\s*```$/', '', $text);

        $decoded = json_decode($text, true);

        if (! is_array($decoded) && preg_match('/\{.*\}/s', $text, $matches) === 1) {
            $decoded = json_decode($matches[0], true);
        }

        if (! is_array($decoded)) {
            throw new OcrException(
                'Hasil OCR AI tidak dapat dibaca sebagai JSON. Silakan coba lagi dengan dokumen yang lebih jelas.',
                422,
            );
        }

        return $decoded;
    }

    private function enrichPurchase(array $extracted, string $documentType = 'purchase', ?string $sourcePurchaseNumber = null): array
    {
        $data = [
            'supplier_name' => $this->cleanString($extracted['supplier_name'] ?? null),
            'invoice_number' => $this->cleanString($extracted['invoice_number'] ?? null),
            'transaction_date' => $this->normalizeDate($extracted['transaction_date'] ?? null),
            'due_date' => $this->normalizeDate($extracted['due_date'] ?? null),
            'payment_type' => $this->normalizePaymentType($extracted['payment_type'] ?? null),
            'tax_mode' => $this->normalizeTaxMode($extracted['tax_mode'] ?? null),
            'tax_rate' => $this->parseTaxRate($extracted['tax_rate'] ?? null),
            'tax_amount' => $this->parseNumber($extracted['tax_amount'] ?? null),
            'shipping_cost' => $this->parseNumber($extracted['shipping_cost'] ?? null),
            'purchase_discount' => $this->parseNumber($extracted['purchase_discount'] ?? null),
            'total' => $this->parseNumber($extracted['total'] ?? null),
        ];

        $items = $this->matchItems($extracted['items'] ?? [], $data['tax_rate']);

        // Barang yang cocok dengan master mengikuti tarif master; tarif dokumen
        // hanya menjadi pembanding agar Admin Pembelian dapat memeriksa konflik.
        $sourceLines = $documentType === 'purchase_return' && $sourcePurchaseNumber
            ? Purchase::query()->with('details')->whereKey($sourcePurchaseNumber)->first()?->details->keyBy('product_code')
            : null;

        $items = array_map(function (array $item) use ($sourceLines, $sourcePurchaseNumber): array {
            $source = $sourceLines?->get($item['product_code']);
            if ($source && $sourcePurchaseNumber) {
                $item['master_tax_rate'] = round((float) $source->tax_rate, 2);
                $item['master_tax_id'] = $source->tax_id;
                $item['master_tax_name'] = $source->tax?->name;
                $item['master_is_taxable'] = (float) $source->tax_rate > 0;
            }
            $masterRate = $item['master_tax_rate'];
            $documentRate = $item['document_tax_rate'];
            $taxRate = $masterRate ?? $documentRate ?? 0.0;

            return [
                ...$item,
                'tax_id' => $item['master_tax_id'] ?? null,
                'tax_rate' => $taxRate,
                'is_taxable' => $taxRate > 0,
                'tax_conflict' => $masterRate !== null && $documentRate !== null
                    && abs($masterRate - $documentRate) >= 0.001,
            ];
        }, $items);

        $matched = collect($items)->where('matched', true)->count();

        return [
            'data' => $data,
            'supplier' => $this->matchSupplier($data['supplier_name']),
            'items' => $items,
            'summary' => [
                'items_total' => count($items),
                'items_matched' => $matched,
                'items_unmatched' => count($items) - $matched,
                'items_taxable' => count(array_filter($items, fn (array $item): bool => $item['is_taxable'])),
                'items_non_taxable' => count(array_filter($items, fn (array $item): bool => ! $item['is_taxable'])),
                'tax_conflicts' => count(array_filter($items, fn (array $item): bool => $item['tax_conflict'])),
            ],
        ];
    }

    private function matchSupplier(?string $name): ?array
    {
        if ($name === null) {
            return null;
        }

        $needle = mb_strtolower($name);

        $like = Supplier::query()
            ->whereRaw('LOWER(name) LIKE ?', ['%'.$needle.'%'])
            ->orderBy('name')
            ->first();

        if ($like) {
            return [
                'supplier_code' => $like->supplier_code,
                'supplier_name' => $like->name,
                'match_score' => 100.0,
            ];
        }

        $best = null;
        $bestScore = 0.0;

        foreach (Supplier::query()->get(['supplier_code', 'name']) as $supplier) {
            $candidate = mb_strtolower(trim((string) $supplier->name));

            if ($candidate === '') {
                continue;
            }

            if ($candidate === $needle) {
                $score = 100.0;
            } else {
                similar_text($needle, $candidate, $percent);
                $score = (float) $percent;

                if (str_contains($candidate, $needle) || str_contains($needle, $candidate)) {
                    $score = max($score, 85.0);
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $supplier;
            }
        }

        if ($best === null || $bestScore < self::SUPPLIER_MATCH_THRESHOLD) {
            return null;
        }

        return [
            'supplier_code' => $best->supplier_code,
            'supplier_name' => $best->name,
            'match_score' => round($bestScore, 1),
        ];
    }

    private function matchItems(mixed $rawItems, ?float $headerTaxRate = null): array
    {
        if (! is_array($rawItems) || $rawItems === []) {
            return [];
        }

        $products = Product::query()->get(['code', 'name', 'unit', 'unit_price', 'is_taxable', 'tax_rate', 'tax_id']);
        $items = [];

        foreach ($rawItems as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }

            $name = $this->cleanString($rawItem['product_name'] ?? $rawItem['name'] ?? null);
            $quantity = $this->parseNumber($rawItem['quantity'] ?? null);
            $unitPrice = $this->parseNumber($rawItem['unit_price'] ?? null);

            if ($name === null && $quantity === null) {
                continue;
            }

            [$product, $score] = $name !== null
                ? $this->bestProduct($name, $unitPrice, $products)
                : [null, 0.0];

            $documentFlag = $this->parseTaxFlag($rawItem['is_taxable'] ?? null);
            $documentRate = $this->parseTaxRate($rawItem['tax_rate'] ?? null);
            if ($documentRate === null && $documentFlag !== null) {
                $documentRate = $documentFlag ? $headerTaxRate : 0.0;
            }
            $masterRate = $product ? round(max(0, min(100, (float) $product->tax_rate)), 2) : null;

            $items[] = [
                'product_name' => $name,
                'product_code' => $product?->code,
                'matched' => $product !== null,
                'match_score' => $score,
                'system_product_name' => $product?->name,
                'unit' => $product?->unit,
                'unit_price' => $unitPrice,
                'system_unit_price' => $product ? (float) $product->unit_price : null,
                'quantity' => $quantity,
                'subtotal' => $this->parseNumber($rawItem['subtotal'] ?? null),
                'master_tax_rate' => $masterRate,
                'master_tax_id' => $product?->tax_id,
                'master_tax_name' => $product?->tax?->name,
                'document_tax_rate' => $documentRate,
                'master_is_taxable' => $masterRate !== null ? $masterRate > 0 : null,
                'document_is_taxable' => $documentRate !== null ? $documentRate > 0 : null,
            ];
        }

        return $items;
    }

    /** @param Collection<int, Product> $products */
    private function bestProduct(string $name, ?float $unitPrice, Collection $products): array
    {
        $needle = mb_strtolower($name);
        $best = null;
        $bestScore = 0.0;

        foreach ($products as $product) {
            $productName = mb_strtolower(trim((string) $product->name));
            $productCode = mb_strtolower(trim((string) $product->code));

            if ($needle === $productCode || ($productName !== '' && $needle === $productName)) {
                return [$product, 100.0];
            }

            similar_text($needle, $productName, $percent);
            $score = (float) $percent;

            if ($productName !== '' && (str_contains($productName, $needle) || str_contains($needle, $productName))) {
                $score = max($score, 82.0);
            }

            if ($unitPrice !== null && $unitPrice > 0 && (float) $product->unit_price > 0) {
                $difference = abs((float) $product->unit_price - $unitPrice);
                if ($difference / (float) $product->unit_price < 0.01) {
                    $score += 5.0;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $product;
            }
        }

        return $bestScore >= self::PRODUCT_MATCH_THRESHOLD ? [$best, round($bestScore, 1)] : [null, round($bestScore, 1)];
    }

    private function parseTaxRate(mixed $value): ?float
    {
        $rate = $this->parseNumber($value);

        return $rate === null ? null : round(max(0, min(100, $rate)), 2);
    }

    /** Terima true/false, "ya"/"tidak", 1/0, maupun teks pajak umum dari hasil OCR. */
    private function parseTaxFlag(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value > 0;
        }

        $value = mb_strtolower((string) $this->cleanString($value));

        return match (true) {
            in_array($value, ['ya', 'yes', 'true', 'kena', 'kena ppn', 'taxable'], true) => true,
            in_array($value, ['tidak', 'no', 'false', 'non', 'non-ppn', 'non_tax', 'tidak kena', 'tidak kena ppn', 'exempt'], true) => false,
            default => null,
        };
    }

    private function normalizePaymentType(mixed $value): ?string
    {
        $value = mb_strtolower((string) $this->cleanString($value));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, 'credit') || str_contains($value, 'kredit') || str_contains($value, 'tempo')) {
            return 'credit';
        }

        if (str_contains($value, 'cash') || str_contains($value, 'tunai') || str_contains($value, 'lunas')) {
            return 'cash';
        }

        return null;
    }

    private function normalizeTaxMode(mixed $value): ?string
    {
        $value = mb_strtolower((string) $this->cleanString($value));

        if ($value === '') {
            return null;
        }

        if (in_array($value, ['exclusive', 'inclusive', 'non_tax'], true)) {
            return $value;
        }

        if (str_contains($value, 'inclusive') || str_contains($value, 'termasuk')) {
            return 'inclusive';
        }

        if (str_contains($value, 'non') || str_contains($value, 'tanpa')) {
            return 'non_tax';
        }

        if (str_contains($value, 'exclusive') || str_contains($value, 'eksklusif') || str_contains($value, 'tidak termasuk')) {
            return 'exclusive';
        }

        return null;
    }

    private function normalizeDate(mixed $value): ?string
    {
        $value = $this->cleanString($value);

        if ($value === null) {
            return null;
        }

        $value = (string) preg_replace('/\s+/', ' ', $value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d', 'm/d/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            } catch (Throwable) {
                // Coba format berikutnya.
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function parseNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $string = (string) preg_replace('/[^0-9,.\-]/u', '', (string) $value);

        if ($string === '' || $string === '-') {
            return null;
        }

        $negative = str_starts_with($string, '-');
        $string = str_replace('-', '', $string);

        $hasDot = str_contains($string, '.');
        $hasComma = str_contains($string, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($string, ',') > strrpos($string, '.')) {
                $string = str_replace('.', '', $string);
                $string = str_replace(',', '.', $string);
            } else {
                $string = str_replace(',', '', $string);
            }
        } elseif ($hasComma) {
            $string = str_replace(',', '.', $string);
        } elseif ($hasDot) {
            if (substr_count($string, '.') > 1 || preg_match('/^\d{1,3}(\.\d{3})+$/', $string) === 1) {
                $string = str_replace('.', '', $string);
            }
        }

        if (! is_numeric($string)) {
            return null;
        }

        $number = (float) $string;

        return $negative ? -$number : $number;
    }

    private function cleanString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $string === '' ? null : $string;
    }

    /** Hilangkan prefix "models/" agar URL tidak menjadi models/models/.... */
    private function normalizeModel(string $model): string
    {
        $model = preg_replace('#^models/#i', '', trim($model)) ?? '';

        return trim($model, '/') !== '' ? trim($model, '/') : 'gemini-3.5-flash-lite';
    }

    private function maskedUrl(string $url): string
    {
        return (string) preg_replace('/([?&]key=)[^&]*/', '$1***', $url);
    }

    private function resolveMimeType(UploadedFile $file): string
    {
        $mime = $file->getMimeType();

        if (is_string($mime) && $mime !== '') {
            return $mime;
        }

        return match (mb_strtolower($file->getClientOriginalExtension())) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
