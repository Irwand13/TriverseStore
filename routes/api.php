<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// API TriverseStore — Sprint 09: semua endpoint products
// dilindungi JWT (PPT Task 02). Alurnya:
// 1. POST /api/login dengan email + password -> dapat JWT.
// 2. Kirim JWT di header "Authorization: Bearer <token>"
//    pada setiap request ke /api/products.
// Tanpa token -> 401 {"message": "Unauthorized"};
// token invalid/kedaluwarsa -> 401 {"message": "Token invalid"}.
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('jwt.auth')->group(function () {
    // GET /api/products, GET /api/products/{id},
    // POST /api/products, PUT /api/products/{id},
    // DELETE /api/products/{id} — lima endpoint Sprint 08,
    // kini semuanya wajib JWT.
    Route::apiResource('products', ProductController::class)
        ->parameters(['products' => 'product'])
        ->names('api.products');
});
