<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\RitualController;
use App\Http\Controllers\ShareController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// ritual-http spec: the front end names an action; the server decides every result.
Route::prefix('ritual')->name('ritual.')->middleware('throttle:ritual')->controller(RitualController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/start', 'start')->name('start');
    Route::post('/draw', 'draw')->name('draw');
    Route::post('/throw', 'throw')->name('throw');
    Route::post('/leave', 'leave')->name('leave');
    Route::get('/fortune', 'fortune')->name('fortune');
});

// share-link spec: only the name comes from the request; stick and time come from the session.
Route::post('/ritual/share', [ShareController::class, 'store'])->middleware('throttle:ritual')->name('ritual.share');
Route::get('/r/{reading}', [ShareController::class, 'show'])->whereUlid('reading')->name('readings.show');

// i18n spec: the visitor's language is presentation only; it never reaches the ritual endpoints.
Route::post('/locale', [LocaleController::class, 'update'])->middleware('throttle:ritual')->name('locale.update');
