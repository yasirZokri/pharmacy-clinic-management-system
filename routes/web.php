<?php

use App\Http\Controllers\BatchController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('products', ProductController::class)->except(['show', 'destroy']);
    Route::patch('products/{product}/toggle-active', [ProductController::class, 'toggleActive'])
        ->name('products.toggle-active');

    Route::get('products/{product}/batches', [BatchController::class, 'index'])
        ->name('products.batches.index');
    Route::post('products/{product}/batches', [BatchController::class, 'store'])
        ->name('products.batches.store');
    Route::post('batches/{batch}/write-off', [BatchController::class, 'writeOff'])
        ->name('batches.write-off');

    Route::get('stock', [StockController::class, 'index'])->name('stock.index');

    Route::resource('patients', PatientController::class);

    Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
    Route::post('queue', [QueueController::class, 'store'])->name('queue.store');
    Route::delete('queue/{visit}', [QueueController::class, 'cancel'])->name('queue.cancel');

    Route::get('doctor', [DoctorController::class, 'index'])->name('doctor.index');
    Route::post('visits/{visit}/start', [DoctorController::class, 'start'])->name('visits.start');
    Route::post('visits/{visit}/finish', [DoctorController::class, 'finish'])->name('visits.finish');
    Route::get('visits/{visit}/prescription', [PrescriptionController::class, 'show'])->name('visits.prescription');
});

require __DIR__.'/auth.php';
