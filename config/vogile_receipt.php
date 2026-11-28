<?php

return [
    // Nomor faktur contoh: 26026374 - 21. Atur angka awal sesuai nomor terakhir perusahaan.
    'sequence_start' => (int) env('VOGILE_RECEIPT_START', 26026375),
    'suffix' => (string) env('VOGILE_RECEIPT_SUFFIX', '21'),
];
