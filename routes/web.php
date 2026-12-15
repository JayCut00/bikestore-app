<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Portal\CustomerTicketController;
use App\Http\Controllers\TicketSlipController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/login', [LoginController::class, 'store'])->middleware('guest')->name('login');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::put('/password', [PasswordController::class, 'update'])->middleware('auth')->name('password.update');

Route::get('/tickets/{ticket:number}/beleg', TicketSlipController::class)->middleware(['auth', EnsurePasswordIsChanged::class])->name('tickets.slip');

// The customer's personal link. The random token is the only key, so guessing is rate limited.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/auftrag/{ticket:public_token}', [CustomerTicketController::class, 'show'])->name('customer.ticket');
    Route::post('/auftrag/{ticket:public_token}/antwort', [CustomerTicketController::class, 'decide'])->name('customer.decide');
});
