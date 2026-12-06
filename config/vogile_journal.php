<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Jurnal VOGILE
|--------------------------------------------------------------------------
|
| Seluruh pasangan jurnal ditetapkan di kode program, bukan tabel mapping.
| Referensi akun menggunakan nama akun pada Master COA. Kode COA tetap
| boleh diubah Owner; sistem mengambil kode terbaru dari baris COA tersebut.
|
| Jika nama akun yang menjadi acuan konfigurasi diubah, sesuaikan nama akun
| pada file ini agar proses penjurnalan tetap menemukan akun yang benar.
|
*/

return [
    // Nama akun harus sama dengan kolom `name` pada chart_of_accounts.
    'accounts' => [
        'cash' => 'Kas',
        'bank' => 'Bank',
        'accounts_receivable' => 'Piutang Usaha',
        'inventory' => 'Persediaan Barang Dagang',
        'accounts_payable' => 'Utang Usaha',
        'ppn_input' => 'PPN Masukan',
        'ppn_output' => 'PPN Keluaran',
        'sales_revenue' => 'Penjualan',
        'sales_returns' => 'Retur Penjualan',
        'cost_of_goods_sold' => 'Harga Pokok Penjualan',
        'expense_salary' => 'Beban Gaji',
        'expense_rent' => 'Beban Sewa',
        'expense_utilities' => 'Beban Listrik dan Air',
        'expense_communication' => 'Beban Internet dan Telepon',
        'expense_transportation' => 'Beban Transportasi',
        'expense_supplies' => 'Beban Perlengkapan',
        'expense_maintenance' => 'Beban Pemeliharaan dan Perbaikan',
        'expense_admin_general' => 'Beban Administrasi dan Umum',
    ],

    // Tarif PPh badan (%) untuk nominal otomatis pada Transaksi Pajak.
    'income_tax_rate' => 22,

    // Pilihan yang dapat diinput Kasir. Akun penyusutan tidak ditampilkan
    // karena memerlukan proses dan kebijakan penyusutan aset tersendiri.
    'expense_input_accounts' => [
        'Beban Gaji',
        'Beban Sewa',
        'Beban Listrik dan Air',
        'Beban Internet dan Telepon',
        'Beban Transportasi',
        'Beban Perlengkapan',
        'Beban Pemeliharaan dan Perbaikan',
        'Beban Administrasi dan Umum',
    ],

    // Pasangan PPN selalu menggunakan akun Kas, terlepas dari apakah DPP
    // transaksi dicatat terhadap Piutang Usaha atau Utang Usaha. Untuk retur,
    // arah pasangan PPN dibalik tetapi tetap menggunakan akun Kas.
    'mappings' => [
        'purchase' => [
            'cash' => ['debit' => 'inventory', 'credit' => 'cash', 'tax_debit' => 'ppn_input', 'tax_credit' => 'cash'],
            'credit' => ['debit' => 'inventory', 'credit' => 'accounts_payable', 'tax_debit' => 'ppn_input', 'tax_credit' => 'cash'],
        ],
        'payable_payment' => [
            'cash' => ['debit' => 'accounts_payable', 'credit' => 'cash'],
            'bank' => ['debit' => 'accounts_payable', 'credit' => 'bank'],
        ],
        'purchase_return' => [
            'cash' => ['debit' => 'cash', 'credit' => 'inventory', 'tax_debit' => 'cash', 'tax_credit' => 'ppn_input'],
            'credit' => ['debit' => 'accounts_payable', 'credit' => 'inventory', 'tax_debit' => 'cash', 'tax_credit' => 'ppn_input'],
        ],
        'sale' => [
            'cash' => ['debit' => 'cash', 'credit' => 'sales_revenue', 'tax_debit' => 'cash', 'tax_credit' => 'ppn_output'],
            'credit' => ['debit' => 'accounts_receivable', 'credit' => 'sales_revenue', 'tax_debit' => 'cash', 'tax_credit' => 'ppn_output'],
        ],
        'sale_hpp' => [
            'fifo' => ['debit' => 'cost_of_goods_sold', 'credit' => 'inventory'],
        ],
        // Form pembayaran piutang menggunakan akun Kas.
        'receivable_payment' => [
            'default' => ['debit' => 'cash', 'credit' => 'accounts_receivable'],
        ],
        'sale_return' => [
            'cash' => ['debit' => 'sales_returns', 'credit' => 'cash', 'tax_debit' => 'ppn_output', 'tax_credit' => 'cash'],
            'credit' => ['debit' => 'sales_returns', 'credit' => 'accounts_receivable', 'tax_debit' => 'ppn_output', 'tax_credit' => 'cash'],
        ],
        'sale_return_hpp' => [
            'fifo' => ['debit' => 'inventory', 'credit' => 'cost_of_goods_sold'],
        ],
    ],
];
