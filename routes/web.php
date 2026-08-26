<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Volt::route('loans/manage', 'loans.index')->name('loans.manage');
    Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
    Volt::route('loans/{loan}/schedule', 'loans.schedule')->name('loans.schedule');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
