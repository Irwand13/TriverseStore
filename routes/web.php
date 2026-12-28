<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TopUpController;
use Illuminate\Support\Facades\Route;

// Halaman utama: landing hero + produk unggulan.
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/products', [ProductController::class, 'index']);

// Market: katalog lengkap dengan cari, filter, dan urutkan.
Route::get('/market', [ProductController::class, 'market'])->name('market');

// Tentang kami.
Route::view('/tentang', 'tentang')->name('tentang');

// Top up game (demo, tanpa payment gateway).
Route::get('/topup', [TopUpController::class, 'create'])->name('topup.create');
Route::post('/topup', [TopUpController::class, 'store'])->name('topup.store');
Route::get('/topup/{id}', [TopUpController::class, 'show'])->name('topup.show');

// Akun: hanya untuk user yang sudah login.
Route::get('/akun', [AccountController::class, 'show'])->name('akun')->middleware('auth');

// Auth hand-rolled: daftar, masuk, keluar.
Route::get('/register', [RegisterController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Rute CRUD produk. Polanya sama seperti contoh route di PPT
// (Route::get menerima request, mengembalikan response),
// hanya saja tiap rute diteruskan ke method Controller.
// Tulis/ubah/hapus hanya untuk user login; tamu diarahkan
// ke /login oleh middleware auth.
Route::get('/products/create', [ProductController::class, 'create'])->name('products.create')->middleware('auth');
Route::post('/products', [ProductController::class, 'store'])->name('products.store')->middleware('auth');
Route::get('/products/{id}', [ProductController::class, 'show'])->name('products.show');
Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products.edit')->middleware('auth');
Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update')->middleware('auth');
Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy')->middleware('auth');


// Chat pembeli-penjual, notifikasi, dan panel admin.
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/mulai/{productId}', [ChatController::class, 'start'])->name('chat.start');
    Route::get('/chat/{id}', [ChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/{id}/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{id}', [ChatController::class, 'store'])->name('chat.store');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transaksi/mulai/{productId}', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transaksi/{id}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transaksi/{id}/bayar', [TransactionController::class, 'bayar'])->name('transactions.bayar');
    Route::post('/transaksi/{id}/serahkan', [TransactionController::class, 'serahkan'])->name('transactions.serahkan');
    Route::post('/transaksi/{id}/terima', [TransactionController::class, 'terima'])->name('transactions.terima');
    Route::post('/transaksi/{id}/sengketa', [TransactionController::class, 'sengketa'])->name('transactions.sengketa');
    Route::post('/transaksi/{id}/batal', [TransactionController::class, 'batal'])->name('transactions.batal');
    Route::post('/admin/transaksi/{id}/tahan', [TransactionController::class, 'adminTahan'])->name('admin.transactions.tahan');
    Route::post('/admin/transaksi/{id}/putusan', [TransactionController::class, 'adminPutusan'])->name('admin.transactions.putusan');

    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::put('/admin/produk/{id}/status', [AdminController::class, 'productStatus'])->name('admin.products.status');
    Route::delete('/admin/produk/{id}', [AdminController::class, 'productDestroy'])->name('admin.products.destroy');
    Route::put('/admin/topup/{id}/status', [AdminController::class, 'topupStatus'])->name('admin.topup.status');
    Route::put('/admin/pengguna/{id}/admin', [AdminController::class, 'userToggleAdmin'])->name('admin.users.toggleAdmin');
});
