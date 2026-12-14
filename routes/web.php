<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\MonthlyExpectationController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    // login route
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    // Register
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');

    // Forgot & Reset Password
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});



// Family Route
// Route::get('/family', [FamilyController::class, 'index'])->name('family.index');

// UserAccount Route
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Dashboard Route
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    // Bank Accounts Route
    Route::get('/bank-accounts', [AccountController::class, 'index'])->name('bank-accounts.index');
    Route::get('/bank-accounts/create', [AccountController::class, 'create'])->name('bank-accounts.create');
    Route::post('/bank-accounts/store', [AccountController::class, 'store'])->name('bank-accounts.store');
    Route::get('/bank-accounts/{id}/edit', [AccountController::class, 'edit'])->name('bank-accounts.edit');
    Route::put('/bank-accounts/{id}', [AccountController::class, 'update'])->name('bank-accounts.update');
    Route::delete('/bank-accounts/{id}', [AccountController::class, 'destroy'])->name('bank-accounts.destroy');

    // Categories Route
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories/store', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Transactions Route
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions/store', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{id}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // Monthly Expectations Route
    Route::get('/monthly-expectations', [MonthlyExpectationController::class, 'index'])->name('monthly-expectations.index');
    Route::get('/monthly-expectations/create', [MonthlyExpectationController::class, 'create'])->name('monthly-expectations.create');
    Route::post('/monthly-expectations/store', [MonthlyExpectationController::class, 'store'])->name('monthly-expectations.store');
    Route::get('/monthly-expectations/{id}/edit', [MonthlyExpectationController::class, 'edit'])->name('monthly-expectations.edit');
    Route::put('/monthly-expectations/{id}', [MonthlyExpectationController::class, 'update'])->name('monthly-expectations.update');
    Route::delete('/monthly-expectations/{id}', [MonthlyExpectationController::class, 'destroy'])->name('monthly-expectations.destroy');

    // Profile Route
    
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Family Management Route
    Route::post('/family/create', [FamilyController::class, 'store'])->name('family.store');
    Route::post('/family/join', [FamilyController::class, 'join'])->name('family.join');
    Route::post('/family/leave', [FamilyController::class, 'leave'])->name('family.leave');
    Route::delete('/family/disband', [FamilyController::class, 'disband'])->name('family.disband');

    // History Route
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

});
 