<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\InventoryLayer;
use App\Models\Product;
use App\Models\Tax;
use App\Services\CodeGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar barang dengan filter kategori
     * dan dropdown kode barang.
     */
    public function index(Request $request): View
    {
        // Daftar kategori barang
        $categories = [
            'Food',
            'Non Food',
            'Oreka',
        ];

        // Mengambil seluruh kode barang yang terdaftar
        $productCodes = Product::query()
            ->orderBy('code')
            ->pluck('code');

        // Mengambil filter dari pengguna
        $selectedCategory = $request->query('category', '');
        $selectedCode = $request->query('code', '');

        // Query dasar data barang
        $query = Product::query()
            ->with('tax');

        // Filter berdasarkan kategori
        if (in_array($selectedCategory, $categories, true)) {
            $query->where('category', $selectedCategory);
        } else {
            $selectedCategory = '';
        }

        // Filter berdasarkan kode barang
        if ($selectedCode !== '') {
            if ($productCodes->contains($selectedCode)) {
                $query->where('code', $selectedCode);
            } else {
                $selectedCode = '';
            }
        }

        // Mengurutkan dan menampilkan data barang
        $products = $query
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', compact(
            'products',
            'categories',
            'productCodes',
            'selectedCategory',
            'selectedCode'
        ));
    }

    /**
     * Menampilkan form tambah barang.
     */
    public function create(): View
    {
        $defaultTax = Tax::query()
            ->where('code', 'PPN-11')
            ->where('is_active', true)
            ->first();

        return view('products.form', [
            'product' => new Product([
                'is_taxable' => true,
                'tax_rate' => 11,
                'tax_id' => $defaultTax?->getKey(),
            ]),
            'taxes' => Tax::query()
                ->where('is_active', true)
                ->orderBy('rate')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Menyimpan barang baru.
     */
    public function store(
        StoreProductRequest $request,
        CodeGeneratorService $codes
    ): RedirectResponse {

        $data = $this->resolveTaxAttributes(
            $request->validated()
        );

        $openingQuantity = round(
            (float) $data['opening_stock_quantity'],
            2
        );

        $openingDate = $data['opening_stock_date'] ?? null;

        $openingUnitCost = isset($data['opening_unit_cost'])
            ? round((float) $data['opening_unit_cost'], 6)
            : null;

        unset(
            $data['opening_stock_quantity'],
            $data['opening_stock_date'],
            $data['opening_unit_cost']
        );

        DB::transaction(function () use (
            $data,
            $openingQuantity,
            $openingDate,
            $openingUnitCost,
            $codes
        ): void {

            $product = Product::create([
                ...$data,
                'code' => $codes->next('product'),
                'stock_quantity' => $openingQuantity,
                'opening_stock_quantity' => $openingQuantity,
                'opening_stock_date' => $openingQuantity > 0
                    ? $openingDate
                    : null,
                'opening_unit_cost' => $openingQuantity > 0
                    ? $openingUnitCost
                    : null,
            ]);

            // Mencatat saldo awal sebagai layer FIFO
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

        return redirect()
            ->route('products.index')
            ->with(
                'status',
                'Barang berhasil ditambahkan. Saldo awal telah dicatat sebagai layer pertama FIFO dan tidak dapat diubah melalui master barang.'
            );
    }

    /**
     * Menampilkan form edit barang.
     */
    public function edit(Product $product): View
    {
        $product->load('tax');

        $taxes = Tax::query()
            ->where('is_active', true)
            ->orderBy('rate')
            ->orderBy('name')
            ->get();

        if (
            $product->tax &&
            ! $taxes->contains('id', $product->tax_id)
        ) {
            $taxes->push($product->tax);
        }

        return view('products.form', compact(
            'product',
            'taxes'
        ));
    }

    /**
     * Memperbarui data barang.
     */
    public function update(
        StoreProductRequest $request,
        Product $product
    ): RedirectResponse {

        // Saldo stok dan data saldo awal tidak diubah melalui master barang.
        // Tarif PPN boleh diperbarui tanpa mengubah transaksi lama.
        $data = $this->resolveTaxAttributes(
            $request->validated()
        );

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with(
                'status',
                'Data barang berhasil diperbarui. Saldo stok tetap dikelola melalui transaksi.'
            );
    }

    /**
     * Mengatur atribut pajak barang.
     *
     * Jika tax_id kosong, barang menggunakan Non-PPN
     * dengan tarif pajak 0%.
     */
    private function resolveTaxAttributes(array $data): array
    {
        if (($data['tax_id'] ?? null) === 'non_ppn') {
            // Non-PPN dipilih secara eksplisit di form.
            $data['tax_id'] = null;
            $data['tax_rate'] = 0;
            $data['is_taxable'] = false;

            return $data;
        }

        if (empty($data['tax_id'])) {
            $data['tax_id'] = null;

            if (! array_key_exists('tax_rate', $data)) {
                $data['tax_rate'] = 0;
                $data['is_taxable'] = false;

                return $data;
            }
        }

        if (array_key_exists('tax_rate', $data)) {
            $data['is_taxable'] = (float) $data['tax_rate'] > 0;
        }

        return $data;
    }
}
