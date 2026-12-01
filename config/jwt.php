<?php

// Konfigurasi JWT Sprint 09. Secret diambil dari JWT_SECRET;
// bila belum diisi, APP_KEY dipakai supaya login API langsung
// jalan sesudah pull tanpa langkah konfigurasi tambahan.
// Untuk production, isi JWT_SECRET dengan string acak yang
// panjang dan jangan pernah commit ke repo.
return [
    'secret' => env('JWT_SECRET', env('APP_KEY')),

    'ttl' => (int) env('JWT_TTL', 60),

    'algo' => 'HS256',
];
