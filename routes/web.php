<?php

use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('dashboard', [
//         'penjualList' => [],
//     ]);
// })->name('dashboard');

Route::get('/', [App\Http\Controllers\PembeliFrontendController::class, 'index'])->name('dashboard');
Route::get('/toko/{id}', [App\Http\Controllers\PembeliFrontendController::class, 'show'])->name('penjual.detail');
Route::post('/ulasan', [App\Http\Controllers\PembeliFrontendController::class, 'storeUlasan'])->name('ulasan.store');

// Route sementara agar link Login & Daftar di navbar tidak error
Route::get('/login', fn () => 'Halaman Login')->name('login');
Route::get('/register', fn () => 'Halaman Register')->name('register');
