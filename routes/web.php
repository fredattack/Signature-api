<?php

use App\Http\Controllers\WaitlistLeaveController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Opened from the link in each mail sent to the waitlist
Route::middleware([SetLocale::class, 'signed:relative'])->group(function () {
    Route::get('/waitlist/{entry}/leave', [WaitlistLeaveController::class, 'show'])->name('waitlist.leave');
    Route::post('/waitlist/{entry}/leave', [WaitlistLeaveController::class, 'destroy']);
});
