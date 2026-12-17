<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PotatoPurchaseController;
use App\Http\Controllers\SupplierPaymentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'owner'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('carts', CartController::class)->only(['index', 'edit', 'update']);

    Route::resource('purchases', PotatoPurchaseController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('purchases/{purchase}/payments', [SupplierPaymentController::class, 'store'])->name('purchases.payments.store');
    Route::get('debts', [SupplierPaymentController::class, 'index'])->name('debts.index');
});

require __DIR__.'/auth.php';
