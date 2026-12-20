<?php

use App\Http\Controllers\BatchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TrustHolderController;
use App\Http\Controllers\TrustTransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->homeRoute());
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('verified')
        ->name('dashboard');

    Route::resource('users', UserController::class)->except(['show']);


    Route::get('amanat', [TrustHolderController::class, 'index'])->name('amanat.index');
    Route::get('amanat/create', [TrustHolderController::class, 'create'])->name('amanat.create');
    Route::post('amanat', [TrustHolderController::class, 'store'])->name('amanat.store');
    Route::get('amanat/{holder}', [TrustHolderController::class, 'show'])->name('amanat.show');
    Route::delete('amanat/{holder}', [TrustHolderController::class, 'destroy'])->name('amanat.destroy');
    Route::post('amanat/{holder}/transactions', [TrustTransactionController::class, 'store'])
        ->name('amanat.transactions.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('products/suggest', [ProductController::class, 'suggest'])->name('products.suggest');
    Route::resource('products', ProductController::class)->except(['show', 'destroy']);
    Route::patch('products/{product}/toggle-active', [ProductController::class, 'toggleActive'])
        ->name('products.toggle-active');

    Route::get('products/{product}/batches', [BatchController::class, 'index'])
        ->name('products.batches.index');
    Route::post('products/{product}/batches', [BatchController::class, 'store'])
        ->name('products.batches.store');
    Route::post('products/{product}/discard-stock', [BatchController::class, 'discardStock'])
        ->name('products.discard-stock');
    Route::post('batches/{batch}/write-off', [BatchController::class, 'writeOff'])
        ->name('batches.write-off');
    Route::delete('batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::post('stock/discard-expired', [StockController::class, 'discardExpired'])
        ->name('stock.discard-expired');

    Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::get('sales/search', [SaleController::class, 'search'])->name('sales.search');
    Route::post('sales/quote', [SaleController::class, 'quote'])->name('sales.quote');
    Route::post('sales', [SaleController::class, 'store'])->name('sales.store');

    Route::get('patients/suggest', [PatientController::class, 'suggest'])->name('patients.suggest');
    Route::post('patients/quick', [PatientController::class, 'quickStore'])->name('patients.quick-store');

    Route::get('debts', [DebtController::class, 'index'])->name('debts.index');
    Route::get('debts/{patient}', [DebtController::class, 'show'])->name('debts.show');
    Route::post('debts/{debt}/payments', [DebtController::class, 'storePayment'])->name('debts.payments.store');

    Route::resource('patients', PatientController::class);
    Route::post('patients/{patient}/visit', [PatientController::class, 'storeVisit'])
        ->name('patients.visits.store');

    Route::get('doctor', [DoctorController::class, 'index'])->name('doctor.index');
    Route::post('visits/{visit}/start', [DoctorController::class, 'start'])->name('visits.start');
    Route::post('visits/{visit}/finish', [DoctorController::class, 'finish'])->name('visits.finish');
    Route::delete('visits/{visit}/cancel', [DoctorController::class, 'cancel'])->name('visits.cancel');
    Route::get('visits/{visit}/prescription', [PrescriptionController::class, 'show'])->name('visits.prescription');
    Route::get('visits/{visit}/paper', [PrescriptionController::class, 'paper'])->name('visits.paper');
});

require __DIR__.'/auth.php';
