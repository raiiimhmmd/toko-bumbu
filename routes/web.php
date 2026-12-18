<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->isAdmin() ? 'dashboard' : 'penjualan.create');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Admin dan kasir
    Route::get('/penjualan', [SaleController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan', [SaleController::class, 'store'])->name('penjualan.store');
    Route::get('/riwayat', [SaleController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{sale}', [SaleController::class, 'show'])->name('riwayat.show');
    Route::get('/stok', [StockController::class, 'index'])->name('stok.index');

    // Khusus admin (BR-03)
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('pengguna', UserController::class)->parameters(['pengguna' => 'user'])->only(['index', 'create', 'store', 'edit', 'update']);

        Route::resource('kategori', CategoryController::class)->parameters(['kategori' => 'category'])->only(['index', 'store', 'update', 'destroy']);

        Route::resource('barang', ProductController::class)->parameters(['barang' => 'product'])->except(['show']);
        Route::patch('/barang/{product}/status', [ProductController::class, 'toggle'])->name('barang.toggle');

        Route::get('/stok/riwayat', [StockController::class, 'movements'])->name('stok.riwayat');
        Route::get('/stok/{product}/opname', [StockController::class, 'opnameForm'])->name('stok.opname');
        Route::post('/stok/{product}/opname', [StockController::class, 'opname'])->name('stok.opname.store');

        Route::post('/riwayat/{sale}/batal', [SaleController::class, 'cancel'])->name('riwayat.batal');

        Route::resource('pemasok', SupplierController::class)->parameters(['pemasok' => 'supplier'])->except(['show']);
        Route::resource('pembelian', PurchaseController::class)->parameters(['pembelian' => 'purchase'])->only(['index', 'create', 'store', 'show']);

        Route::get('/laporan', fn () => redirect()->route('laporan.show', 'penjualan'))->name('laporan.index');
        Route::get('/laporan/{jenis}', [ReportController::class, 'show'])->name('laporan.show');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::get('/backup/arsip', [BackupController::class, 'arsip'])->name('backup.arsip');
        Route::get('/backup/unduh', [BackupController::class, 'download'])->name('backup.unduh');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
    });
});
