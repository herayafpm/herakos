<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Manager\ActivityLogController;
use App\Http\Controllers\Manager\AnnouncementController;
use App\Http\Controllers\Manager\AvailabilityController;
use App\Http\Controllers\Manager\BookingController;
use App\Http\Controllers\Manager\DashboardController;
use App\Http\Controllers\Manager\ExpenseController;
use App\Http\Controllers\Manager\ImportController;
use App\Http\Controllers\Manager\InquiryController;
use App\Http\Controllers\Manager\InvoiceController;
use App\Http\Controllers\Manager\MaintenanceTicketController;
use App\Http\Controllers\Manager\PaymentController;
use App\Http\Controllers\Manager\PropertyController;
use App\Http\Controllers\Manager\QrisController;
use App\Http\Controllers\Manager\ReconciliationController;
use App\Http\Controllers\Manager\RenewalController;
use App\Http\Controllers\Manager\ReportController;
use App\Http\Controllers\Manager\SettingController;
use App\Http\Controllers\Manager\StaffController;
use App\Http\Controllers\Manager\SubscriptionController;
use App\Http\Controllers\Manager\TenancyController;
use App\Http\Controllers\Manager\TenantController;
use App\Http\Controllers\Manager\UnitController;
use App\Http\Controllers\PaymentReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:manager,staff', 'org.active'])
    ->prefix('manage')
    ->name('manage.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/langganan', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('/langganan/pilih', [SubscriptionController::class, 'requestPlan'])->name('subscription.request');

        Route::get('/properti', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('/properti/baru', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properti', [PropertyController::class, 'store'])->name('properties.store');
        Route::get('/properti/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properti/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::delete('/properti/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
        Route::delete('/properti/{property}/foto/{photo}', [PropertyController::class, 'destroyPhoto'])->name('properties.photos.destroy');

        Route::get('/kalender', [AvailabilityController::class, 'index'])->name('availability.index');

        Route::get('/unit', [UnitController::class, 'index'])->name('units.index');
        Route::post('/unit', [UnitController::class, 'store'])->name('units.store');
        Route::put('/unit/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::delete('/unit/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

        Route::get('/penghuni', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('/penghuni', [TenantController::class, 'store'])->name('tenants.store');
        Route::put('/penghuni/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::delete('/penghuni/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
        Route::post('/penghuni/{tenant}/undangan-portal', [TenantController::class, 'invitePortal'])->name('tenants.invite');

        Route::get('/kontrak', [TenancyController::class, 'index'])->name('tenancies.index');
        Route::post('/kontrak', [TenancyController::class, 'store'])->name('tenancies.store');
        Route::get('/kontrak/{tenancy}', [TenancyController::class, 'show'])->name('tenancies.show');
        Route::get('/kontrak/{tenancy}/pdf', [DocumentController::class, 'tenancyManager'])->name('tenancies.pdf');
        Route::post('/kontrak/{tenancy}/akhiri', [TenancyController::class, 'end'])->name('tenancies.end');
        Route::post('/kontrak/{tenancy}/deposit', [TenancyController::class, 'settleDeposit'])->name('tenancies.deposit');

        Route::post('/perpanjangan/{renewal}/setujui', [RenewalController::class, 'approve'])->name('renewals.approve');
        Route::post('/perpanjangan/{renewal}/tolak', [RenewalController::class, 'reject'])->name('renewals.reject');

        Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');
        Route::post('/booking/{booking}/batalkan', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/booking/{booking}/check-in', [BookingController::class, 'convert'])->name('bookings.convert');

        Route::get('/tagihan', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/tagihan/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        Route::get('/tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/tagihan/{invoice}/pdf', [DocumentController::class, 'invoiceManager'])->name('invoices.pdf');
        Route::post('/tagihan/{invoice}/pembayaran-manual', [InvoiceController::class, 'storeManualPayment'])->name('invoices.manual-payment');
        Route::post('/tagihan/{invoice}/cicilan', [InvoiceController::class, 'storeInstallments'])->name('invoices.installments.store');
        Route::delete('/tagihan/{invoice}/cicilan', [InvoiceController::class, 'destroyInstallments'])->name('invoices.installments.destroy');
        Route::post('/tagihan/{invoice}/batalkan', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('/pembayaran', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/pembayaran/{payment}/bukti', [PaymentController::class, 'proof'])->name('payments.proof');
        Route::get('/pembayaran/{payment}/kuitansi', [PaymentReceiptController::class, 'manager'])->name('payments.receipt');
        Route::post('/pembayaran/{payment}/verifikasi', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/pembayaran/{payment}/tolak', [PaymentController::class, 'reject'])->name('payments.reject');

        Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/pengeluaran/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/pengeluaran/{expense}/bukti', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
        Route::post('/pengeluaran/kategori', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');

        Route::get('/rekonsiliasi', [ReconciliationController::class, 'index'])->name('reconciliation.index');
        Route::post('/rekonsiliasi/impor', [ReconciliationController::class, 'import'])->middleware('throttle:10,1')->name('reconciliation.import');
        Route::post('/rekonsiliasi/cocokkan-semua', [ReconciliationController::class, 'matchAll'])->name('reconciliation.match-all');
        Route::get('/rekonsiliasi/template/{format}', [ReconciliationController::class, 'template'])->name('reconciliation.template');
        Route::post('/rekonsiliasi/{mutation}/cocokkan', [ReconciliationController::class, 'match'])->name('reconciliation.match');
        Route::post('/rekonsiliasi/{mutation}/abaikan', [ReconciliationController::class, 'ignore'])->name('reconciliation.ignore');

        Route::get('/prospek', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::put('/prospek/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
        Route::delete('/prospek/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');

        Route::get('/laporan-kerusakan', [MaintenanceTicketController::class, 'index'])->name('maintenance.index');
        Route::put('/laporan-kerusakan/{ticket}', [MaintenanceTicketController::class, 'update'])->name('maintenance.update');

        Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

        Route::middleware('role:manager')->group(function (): void {
            Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity.index');

            Route::get('/impor', [ImportController::class, 'index'])->name('import.index');
            Route::post('/impor', [ImportController::class, 'store'])->middleware('throttle:10,1')->name('import.store');
            Route::get('/impor/template/{type}/{format}', [ImportController::class, 'template'])->name('import.template');

            Route::get('/staf', [StaffController::class, 'index'])->name('staff.index');
            Route::post('/staf', [StaffController::class, 'store'])->name('staff.store');
            Route::put('/staf/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staf/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
            Route::post('/staf/{staff}/kirim-ulang', [StaffController::class, 'resend'])->name('staff.resend');

            Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/pengaturan/rekening', [SettingController::class, 'storeBankAccount'])->name('bank-accounts.store');
            Route::put('/pengaturan/rekening/{bankAccount}', [SettingController::class, 'updateBankAccount'])->name('bank-accounts.update');
            Route::delete('/pengaturan/rekening/{bankAccount}', [SettingController::class, 'destroyBankAccount'])->name('bank-accounts.destroy');

            Route::get('/qris', [QrisController::class, 'index'])->name('qris.index');
            Route::put('/qris/{property}', [QrisController::class, 'update'])->name('qris.update');
            Route::post('/qris/{property}/toggle', [QrisController::class, 'toggle'])->name('qris.toggle');
            Route::delete('/qris/{property}', [QrisController::class, 'destroy'])->name('qris.destroy');
            Route::post('/qris/{property}/preview', [QrisController::class, 'preview'])->name('qris.preview');
        });
    });
