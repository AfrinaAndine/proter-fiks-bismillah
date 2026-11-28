<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\InventoryLayer;
use App\Models\Product;
use App\Services\CodeGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('products.index', ['products' => Product::query()->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product()]);
    }

    public function store(StoreProductRequest $request, CodeGeneratorService $codes): RedirectResponse
    {
        $data = $request->validated();
        $openingQuantity = round((float) $data['opening_stock_quantity'], 2);
        $openingDate = $data['opening_stock_date'] ?? null;
        $openingUnitCost = isset($data['opening_unit_cost']) ? round((float) $data['opening_unit_cost'], 6) : null;

        unset($data['opening_stock_quantity'], $data['opening_stock_date'], $data['opening_unit_cost']);

        DB::transaction(function () use ($data, $openingQuantity, $openingDate, $openingUnitCost, $codes): void {
            $product = Product::create([
                ...$data,
                'code' => $codes->next('product'),
                'stock_quantity' => $openingQuantity,
                'opening_stock_quantity' => $openingQuantity,
                'opening_stock_date' => $openingQuantity > 0 ? $openingDate : null,
                'opening_unit_cost' => $openingQuantity > 0 ? $openingUnitCost : null,
            ]);

            if ($openingQuantity > 0) {
                InventoryLayer::create([
                    'product_code' => $product->code,
                    'source_type' => 'opening',
                    'purchase_invoice_number' => null,
                    'received_date' => $openingDate,
                    'initial_quantity' => $openingQuantity,
                    'remaining_quantity' => $openingQuantity,
                    'unit_cost' => $openingUnitCost,
                ]);
            }
        });

        return redirect()->route('products.index')->with('status', 'Barang berhasil ditambahkan. Saldo awal telah dicatat sebagai layer pertama FIFO dan tidak dapat diubah melalui master barang.');
    }

    public function edit(Product $product): View
    {
        return view('products.form', compact('product'));
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        // FormRequest update hanya memvalidasi nama, kategori, dan harga jual.
        // Saldo stok maupun data saldo awal tidak diterima dari request update.
        $product->update($request->validated());

        return redirect()->route('products.index')->with('status', 'Data barang berhasil diperbarui. Saldo stok tetap dikelola melalui transaksi.');
    }
}
