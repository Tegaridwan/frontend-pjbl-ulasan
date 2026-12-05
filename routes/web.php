<?php

use App\Http\Controllers\AuthFrontendController;
use App\Http\Controllers\KategoriFrontendController;
use App\Http\Controllers\PembeliFrontendController;
use App\Http\Controllers\PenjualApiFrontendController;
use App\Http\Middleware\EnsureApiToken;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('dashboard', [
//         'penjualList' => [],
//     ]);
// })->name('dashboard');

Route::get('/', [PembeliFrontendController::class, 'index'])->name('dashboard');
Route::get('/toko/{id}', [PembeliFrontendController::class, 'show'])->name('penjual.detail');
Route::post('/ulasan', [PembeliFrontendController::class, 'storeUlasan'])->name('ulasan.store');

// Route autentikasi
Route::get('/login', [AuthFrontendController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthFrontendController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthFrontendController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthFrontendController::class, 'register'])->name('register.submit');

Route::middleware(EnsureApiToken::class)->group(function () {
    Route::post('/logout', [AuthFrontendController::class, 'logout'])
        ->name('auth.logout');
    Route::get('/admin/kategori', [KategoriFrontendController::class, 'index'])
        ->name('kategori.index');
    Route::post('/admin/kategori', [KategoriFrontendController::class, 'store'])
        ->name('kategori.store');
    Route::get('/admin/kategori/{id}/edit', [KategoriFrontendController::class, 'edit'])
        ->name('kategori.edit');
    Route::put('/admin/kategori/{id}', [KategoriFrontendController::class, 'update'])
        ->name('kategori.update');
    Route::delete('/admin/kategori/{id}', [KategoriFrontendController::class, 'destroy'])
        ->name('kategori.destroy');
    Route::get('/homePenjual', [PenjualApiFrontendController::class, 'dashboard'])
        ->name('homePenjual');
    Route::get('/penjual/profil', [PenjualApiFrontendController::class, 'profil'])
        ->name('penjual.edit');
    Route::post('/penjual/profil', [PenjualApiFrontendController::class, 'storeProfil'])
        ->name('penjual.store');
    Route::get('/penjual/ulasan', [PenjualApiFrontendController::class, 'reviews'])
        ->name('penjual.ulasan');
    Route::post('/respon', [PenjualApiFrontendController::class, 'storeRespon'])
        ->name('respon.store');
});
