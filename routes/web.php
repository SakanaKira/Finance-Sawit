<?php

use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', WorkspaceController::class)->name('dashboard');

Route::get('/{section}', WorkspaceController::class)
    ->whereIn('section', ['nota', 'scan', 'keuangan', 'kasbon', 'pembelian', 'panen', 'persediaan', 'laporan', 'pengguna', 'pengaturan'])
    ->name('workspace');

Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
Route::put('/receipts/{receipt}', [ReceiptController::class, 'update'])->name('receipts.update');
Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');
Route::get('/receipts/{receipt}/image', [ReceiptController::class, 'image'])->name('receipts.image');
