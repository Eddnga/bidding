<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InstructionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\StepController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Shared by office staff and field agents (agents only on their own cases)
    Route::post('/instructions/{instruction}/steps/{step}/complete', [StepController::class, 'complete'])->name('steps.complete');
    Route::post('/instructions/{instruction}/items', [InventoryController::class, 'store'])->name('items.store');

    Route::get('/field', [FieldController::class, 'index'])->name('field.index');
    Route::get('/field/{instruction}', [FieldController::class, 'show'])->name('field.show');

    Route::middleware('role:admin,office')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/instructions', [InstructionController::class, 'index'])->name('instructions.index');
        Route::get('/instructions/create', [InstructionController::class, 'create'])->name('instructions.create');
        Route::post('/instructions', [InstructionController::class, 'store'])->name('instructions.store');
        Route::get('/instructions/{instruction}', [InstructionController::class, 'show'])->name('instructions.show');
        Route::post('/instructions/{instruction}/reserve', [InstructionController::class, 'reserve'])->name('instructions.reserve');

        Route::post('/instructions/{instruction}/charges', [FinanceController::class, 'charges'])->name('finance.charges');
        Route::post('/instructions/{instruction}/expenses', [FinanceController::class, 'expense'])->name('finance.expense');
        Route::post('/instructions/{instruction}/receipts', [FinanceController::class, 'receipt'])->name('finance.receipt');
        Route::post('/instructions/{instruction}/redeem', [FinanceController::class, 'redeem'])->name('finance.redeem');
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');

        Route::get('/register', [RegisterController::class, 'index'])->name('register.index');

        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('/instructions/{instruction}/preview', [DocumentController::class, 'preview'])->name('documents.preview');

        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::post('/users/{user}/password', [UserController::class, 'password'])->name('users.password');
        });
    });
});
