<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KpopController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redirect halaman awal langsung ke beranda /kpop (atau ke login jika belum login)
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('kpop.index')
        : redirect()->route('login');
});

// Beranda K-Pop bisa diakses saat sudah login maupun setelah hapus akun (guest)
Route::get('/kpop', [KpopController::class, 'index'])->name('kpop.index');

// Route Login Manual (hanya bisa diakses jika belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Route CRUD K-Pop, Biodata Member & User (Diproteksi pakai Middleware Auth)
Route::middleware(['auth'])->group(function () {
    Route::get('/kpop/artists/{artist}', [KpopController::class, 'showArtist'])->name('kpop.artists.show');
    Route::put('/kpop/artists/{artist}', [KpopController::class, 'updateArtist'])->name('kpop.artists.update');

    Route::resource('kpop', KpopController::class)->except(['index']);
    Route::resource('users', UserController::class);
});