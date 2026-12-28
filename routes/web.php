<?php

use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', WorkspaceController::class)->name('dashboard');

Route::get('/{section}', WorkspaceController::class)
    ->whereIn('section', ['nota', 'scan', 'manajemen-keuangan', 'keuangan', 'kasbon', 'pembelian', 'panen', 'persediaan', 'laporan', 'pengguna', 'pengaturan'])
    ->name('workspace');

Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
Route::post('/receipt-ocr', ReceiptOcrController::class)->name('receipt-ocr.read');
Route::put('/receipts/{receipt}', [ReceiptController::class, 'update'])->name('receipts.update');
Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');
Route::get('/receipts/{receipt}/image', [ReceiptController::class, 'image'])->name('receipts.image');

Route::patch('/receipts/{receipt}/record-finance', [ReceiptController::class, 'recordFinance'])->name('receipts.record-finance');
Route::patch('/receipts/{receipt}/remove-finance', [ReceiptController::class, 'removeFinance'])->name('receipts.remove-finance');
