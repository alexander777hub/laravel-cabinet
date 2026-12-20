<?php

use App\Http\Controllers\NoteController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\StatusController;
use App\Http\Middleware\Demo;
use Illuminate\Support\Facades\Route;

Route::middleware(Demo::class)->group(function () {
    Route::patch('/orders/853933/status', StatusController::class)->middleware('throttle:notes');
    Route::get('/', [OfferController::class, 'index']);
    Route::get('/products/{position}', [OfferController::class, 'product'])->whereNumber('position');
    Route::patch('/products/{position}', [OfferController::class, 'update'])->whereNumber('position')->middleware('throttle:notes');
    Route::get('/invoice', [OfferController::class, 'invoice']);
    Route::get('/notes', [NoteController::class, 'index']);
    Route::post('/notes', [NoteController::class, 'store'])->middleware('throttle:notes');
    Route::get('/operations/{operation}', [NoteController::class, 'show'])->whereUuid('operation');
});
