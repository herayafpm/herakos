<?php

use App\Http\Controllers\Platform\ArticleController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'platform'])
    ->prefix('platform')
    ->name('platform.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::put('/organisasi/{organization}', [DashboardController::class, 'updateOrganization'])->name('organizations.update');

        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');

        Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('/artikel/baru', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/artikel', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/artikel/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
        Route::put('/artikel/{article}', [ArticleController::class, 'update'])->name('articles.update');
        Route::delete('/artikel/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
    });
