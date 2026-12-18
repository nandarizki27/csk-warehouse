<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CartDailyController;
use App\Http\Controllers\ClosingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\PotatoPurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SupportMaterialController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'owner'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('carts/{cart}/daily', CartDailyController::class)->name('carts.daily');
    Route::resource('carts', CartController::class)->only(['index', 'edit', 'update']);

    Route::resource('purchases', PotatoPurchaseController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('purchases/{purchase}/payments', [SupplierPaymentController::class, 'store'])->name('purchases.payments.store');
    Route::get('distributions', [DistributionController::class, 'index'])->name('distributions.index');
    Route::post('distributions/morning', [DistributionController::class, 'storeMorning'])->name('distributions.morning');
    Route::post('distributions/topup', [DistributionController::class, 'storeTopUp'])->name('distributions.topup');
    Route::delete('distributions/{distribution}', [DistributionController::class, 'destroy'])->name('distributions.destroy');

    Route::get('support-materials', [SupportMaterialController::class, 'index'])->name('support.index');
    Route::post('support-materials', [SupportMaterialController::class, 'store'])->name('support.store');
    Route::delete('support-materials/{usage}', [SupportMaterialController::class, 'destroy'])->name('support.destroy');

    Route::get('closing', [ClosingController::class, 'index'])->name('closing.index');
    Route::post('closing', [ClosingController::class, 'store'])->name('closing.store');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('debts', [SupplierPaymentController::class, 'index'])->name('debts.index');
});

require __DIR__.'/auth.php';
