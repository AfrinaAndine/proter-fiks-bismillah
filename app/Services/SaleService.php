<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Repositories\SaleRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private readonly SaleRepository $repository, private readonly CodeGeneratorService $codes) {}

    /** Fungsi getDataPelanggan() dari class diagram. */
    public function getDataPelanggan(string $customerId): Customer
    {
        return Customer::query()->findOrFail($customerId);
    }

    /** Fungsi getInfoBarang() dari class diagram. */
    public function getInfoBarang(string $productCode): Product
    {
        return Product::query()->findOrFail($productCode);
    }

    /** Fungsi prosesPenjualan() dari class diagram. */
    public function prosesPenjualan(array $data, User $actor): Sale
    {
        return DB::transaction(function () use ($data, $actor): Sale {
            $customer = $this->getDataPelanggan($data['customer_id']);
            $details = collect($data['items'])->map(function (array $item): array {
                $product = $this->getInfoBarang($item['product_code']);
                $quantity = (float) $item['quantity'];

                if ((float) $product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $unitPrice = (float) $item['unit_price'];

                return [
                    'product_code' => $product->getKey(),
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $quantity * $unitPrice,
                ];
            });

            $subtotal = round((float) $details->sum('subtotal'), 2);
            $salesDiscount = round((float) ($data['sales_discount'] ?? 0), 2);

            if ($salesDiscount > $subtotal) {
                throw ValidationException::withMessages([
                    'sales_discount' => 'Diskon penjualan tidak boleh melebihi subtotal barang.',
                ]);
            }

            // PPN 11% dihitung otomatis atas subtotal setelah diskon.
            // Mode exclusive berarti PPN ditambahkan ke DPP.
            $taxableAmount = round(max(0, $subtotal - $salesDiscount), 2);
            $taxRate = 11.00;
            $taxAmount = round($taxableAmount * $taxRate / 100, 2);
            $grandTotal = round($taxableAmount + $taxAmount, 2);
            $paymentType = $data['payment_type'];

            return $this->repository->simpanTransaksi([
                'id' => $this->codes->next('sale'),
                'receipt_number' => $this->codes->nextReceiptNumber(),
                'customer_id' => $customer->getKey(),
                'transaction_date' => $data['transaction_date'],
                'payment_type' => $paymentType,
                'tax_mode' => 'exclusive',
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'sales_discount' => $salesDiscount,
                'cash_discount_rate' => 0,
                'cash_discount_deadline' => null,
                'due_date' => $paymentType === 'credit' ? ($data['due_date'] ?? null) : null,
                'total' => $grandTotal,
                'status' => 'pending',
                'created_by' => $actor->getKey(),
            ], $details->all());
        });
    }


}
