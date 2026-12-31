<?php

use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'show'])->name('login');
    Route::post('/masuk', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/masuk/dua-faktor', [LoginController::class, 'showChallenge'])->name('login.two-factor');
    Route::post('/masuk/dua-faktor', [LoginController::class, 'verifyChallenge'])->middleware('throttle:6,1')->name('login.two-factor.verify');

    Route::get('/daftar', [RegisterController::class, 'show'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');

    Route::get('/lupa-sandi', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::get('/undangan/{token}', [InvitationController::class, 'show'])->name('invitation.show');
Route::post('/undangan/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitation.accept');

Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/notifikasi', [ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');
    Route::post('/profil/dua-faktor/mulai', [ProfileController::class, 'startTwoFactor'])->name('profile.two-factor.start');
    Route::post('/profil/dua-faktor/konfirmasi', [ProfileController::class, 'confirmTwoFactor'])->name('profile.two-factor.confirm');
    Route::post('/profil/dua-faktor/nonaktifkan', [ProfileController::class, 'disableTwoFactor'])->name('profile.two-factor.disable');
    Route::post('/profil/dua-faktor/kode-pemulihan', [ProfileController::class, 'regenerateRecoveryCodes'])->name('profile.two-factor.recovery-codes');
    Route::delete('/profil/sesi', [ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.destroy-others');
    Route::delete('/profil/sesi/{device}', [ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/terbaru', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    Route::post('/notifikasi/push/langganan', [PushSubscriptionController::class, 'store'])->name('notifications.push.subscribe');
    Route::delete('/notifikasi/push/langganan', [PushSubscriptionController::class, 'destroy'])->name('notifications.push.unsubscribe');
    Route::post('/notifikasi/push/uji', [PushSubscriptionController::class, 'testPush'])->middleware('throttle:5,1')->name('notifications.push.test');
    Route::delete('/notifikasi/push/perangkat/{device}', [PushSubscriptionController::class, 'destroyDevice'])->name('notifications.push.devices.destroy');
});
