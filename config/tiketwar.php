<?php

return [
    'customer_url' => env('TIKETWAR_CUSTOMER_URL', 'http://localhost:5173'),
    // Batas pembelian disepakati kelompok; web dan API memakai nilai yang sama.
    'batas_pembelian_per_pesanan' => 5,
];
