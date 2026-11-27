<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EstablishmentController;
use App\Http\Controllers\QrCodeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('establishment', [EstablishmentController::class, 'edit'])->name('establishment.edit');
    Route::patch('establishment', [EstablishmentController::class, 'update'])->name('establishment.update');

    Route::resource('employees', EmployeeController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('qr-codes', QrCodeController::class)->only(['index', 'store', 'update']);
    Route::get('qr-codes/{qr_code}/download', [QrCodeController::class, 'download'])->name('qr-codes.download');
});

require __DIR__.'/settings.php';
