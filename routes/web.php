<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [ProductController::class, 'index'])->name('products.index');

// AJAX endpoints
Route::get('/products/data',          [ProductController::class, 'fetchAll'])->name('products.data');
Route::post('/products',              [ProductController::class, 'store'])->name('products.store');
Route::get('/products/{id}/edit',     [ProductController::class, 'edit'])->name('products.edit');
Route::put('/products/{id}',          [ProductController::class, 'update'])->name('products.update');
