<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\RakController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/katalog-buku', [BukuController::class, 'index'])->name('katalog.buku');
Route::resource('buku', BukuController::class);

Route::resource('rak', RakController::class);

Route::resource('anggota', AnggotaController::class);

Route::resource('peminjaman', PeminjamanController::class);

Route::resource('pengembalian', PengembalianController::class);
Route::put('/pengembalian/{id}/bayar-denda', [PengembalianController::class, 'bayarDenda'])->name('pengembalian.bayar-denda');

Route::resource('pengadaan', PengadaanController::class);
Route::post('/supplier', [PengadaanController::class, 'storeSupplier'])->name('supplier.store');
Route::put('/supplier/{id}', [PengadaanController::class, 'updateSupplier'])->name('supplier.update');
Route::delete('/supplier/{id}', [PengadaanController::class, 'destroySupplier'])->name('supplier.destroy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
