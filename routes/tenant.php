<?php

use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\Tenant\InvoiceController;
use App\Http\Controllers\Tenant\PortalController;
use App\Http\Controllers\Tenant\RenewalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:tenant'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function (): void {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/tagihan', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/tagihan/{invoice}/bayar', [InvoiceController::class, 'pay'])
            ->middleware('throttle:10,1')
            ->name('invoices.pay');
        Route::get('/pembayaran', [PortalController::class, 'payments'])->name('payments.index');
        Route::get('/pembayaran/{payment}/kuitansi', [PaymentReceiptController::class, 'portal'])->name('payments.receipt');

        Route::get('/perpanjangan', [RenewalController::class, 'index'])->name('renewal.index');
        Route::post('/perpanjangan', [RenewalController::class, 'store'])->middleware('throttle:10,1')->name('renewal.store');
    });
