<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EstablishmentController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TipController;
use App\Http\Controllers\TipHistoryController;
use App\Http\Controllers\TipRefundController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('t/{token}', [TipController::class, 'create'])->name('tips.create');
Route::post('t/{token}', [TipController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('tips.store');
Route::get('t/{token}/annule', [TipController::class, 'cancelled'])->name('tips.cancelled');
Route::get('merci', [TipController::class, 'success'])->name('tips.success');

Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('tips', TipHistoryController::class)->name('tips.index');
    Route::post('tips/{tip}/refund', TipRefundController::class)->name('tips.refund');

    Route::get('establishment', [EstablishmentController::class, 'edit'])->name('establishment.edit');
    Route::patch('establishment', [EstablishmentController::class, 'update'])->name('establishment.update');

    Route::resource('employees', EmployeeController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('qr-codes', QrCodeController::class)->only(['index', 'store', 'update']);
    Route::get('qr-codes/{qr_code}/download', [QrCodeController::class, 'download'])->name('qr-codes.download');
});

require __DIR__.'/settings.php';
