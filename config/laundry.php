<?php

/**
 * Data pembayaran yang ditampilkan ke pelanggan. Isi lewat .env; nilai kosong = tidak ditampilkan.
 */
return [
    'bank_nama'      => env('LAUNDRY_BANK_NAMA'),
    'bank_norek'     => env('LAUNDRY_BANK_NOREK'),
    'bank_atas_nama' => env('LAUNDRY_BANK_ATAS_NAMA'),
    'qris_url'       => env('LAUNDRY_QRIS_URL'),
    'ewallet'        => env('LAUNDRY_EWALLET'),
];
