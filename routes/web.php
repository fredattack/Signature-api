<?php

use App\Http\Controllers\ModerationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('moderation')->middleware(['fans.open', 'signed:relative', 'throttle:240,1'])->group(function () {
    Route::get('/', [ModerationController::class, 'index'])->name('moderation');
    Route::get('/images/{id}', [ModerationController::class, 'image'])->whereUuid('id')->name('moderation.image');
    Route::post('/', [ModerationController::class, 'decide'])->name('moderation.decide');
});
