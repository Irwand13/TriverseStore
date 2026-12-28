# TriverseStore

Marketplace akun dan item game dengan rekber (escrow) admin, chat
pembeli-penjual, notifikasi, top up game, dan panel admin. Pembeli dan
penjual bernegosiasi lewat chat, dana transaksi ditahan admin sampai
serah terima akun terkonfirmasi, lalu diteruskan ke penjual.

Live: https://triversestore-production.up.railway.app

## Fitur

- Katalog dan market: cari, filter kategori, urutkan harga, detail listing.
- Jual akun: buat, ubah, dan hapus listing milik sendiri, upload gambar.
- Chat pembeli-penjual per listing dengan tanda sudah dibaca.
- Transaksi rekber: admin mengelola dan menjadi escrow, bukan ikut jual beli.
- Top up game dan riwayat pesanan di halaman Akun.
- Notifikasi aktivitas dan panel admin.
- REST API produk ber-JWT: `POST /api/login`, `GET/POST /api/products`,
  `GET/PUT/DELETE /api/products/{id}`.

## Teknologi

Laravel, Blade, SQLite (default) atau MySQL, JWT HS256 untuk API.

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Lalu buka `http://127.0.0.1:8000`. Rute utama: katalog `/`, market
`/market`, tentang `/tentang`, top up `/topup`, akun `/akun`, chat
`/chat`, detail `/products/{id}`.

PHP 8.2+, ekstensi `pdo_sqlite` aktif bila memakai SQLite. Di Windows
(Laragon) instal dengan `composer install --no-dev` bila versi PHP
belum memenuhi syarat paket dev.

Koleksi Postman untuk API tersedia di
`TriverseStore.postman_collection.json`.
