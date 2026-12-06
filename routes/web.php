<?php

use App\Http\Controllers\AuthFrontendController;
use App\Http\Controllers\KategoriFrontendController;
use App\Http\Controllers\PembeliFrontendController;
use App\Http\Controllers\PenjualApiFrontendController;
use App\Http\Controllers\AdminKategoriFrontendController;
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

Route::middleware(EnsureApiToken::class . ':admin')
    ->prefix('admin')
    ->group(function () {
        Route::get('/kategori', [AdminKategoriFrontendController::class, 'index'])
            ->name('kategori.index');
        Route::post('/kategori', [AdminKategoriFrontendController::class, 'store'])
            ->name('kategori.store');
        Route::get('/kategori/{id}/edit', [AdminKategoriFrontendController::class, 'edit'])
            ->whereNumber('id')
            ->name('kategori.edit');
        Route::put('/kategori/{id}', [AdminKategoriFrontendController::class, 'update'])
            ->whereNumber('id')
            ->name('kategori.update');
        Route::delete('/kategori/{id}', [AdminKategoriFrontendController::class, 'destroy'])
            ->whereNumber('id')
            ->name('kategori.destroy');
    });

Route::middleware(EnsureApiToken::class)->group(function () {
    Route::get('/homePenjual', [PenjualApiFrontendController::class, 'dashboard'])
        ->name('homePenjual');
    Route::get('/penjual/profil', [PenjualApiFrontendController::class, 'profil'])
        ->name('penjual.edit');
    Route::get('/penjual/ulasan', [PenjualApiFrontendController::class, 'reviews'])
        ->name('penjual.ulasan');
    Route::get('/penjual/ulasan/export', [PenjualApiFrontendController::class, 'exportReviews'])
        ->name('penjual.ulasan.export');
    Route::post('/penjual/profil', [PenjualApiFrontendController::class, 'storeProfil'])
        ->name('penjual.store');
    Route::post('/logout', [AuthFrontendController::class, 'logout'])
        ->name('auth.logout');
    Route::post('/respon', [PenjualApiFrontendController::class, 'storeRespon'])
        ->name('respon.store');
});
