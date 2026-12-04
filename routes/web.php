<?php

use App\Http\Controllers\RitualController;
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
