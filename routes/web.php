<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\StatusController;
use App\Http\Middleware\Demo;
use App\Http\Middleware\Employee;
use Illuminate\Support\Facades\Route;

Route::middleware(Demo::class)->group(function () {
    Route::post('/demo/mode', [DemoController::class, 'mode']);
    Route::get('/', [OfferController::class, 'index']);
    Route::get('/products/{position}', [OfferController::class, 'product'])->whereNumber('position');
    Route::get('/invoice', [OfferController::class, 'invoice']);

    Route::middleware(Employee::class)->group(function () {
        Route::post('/demo/reset', [DemoController::class, 'reset']);
        Route::patch('/orders/{number}/status', StatusController::class)->middleware('throttle:notes');
        Route::patch('/products/{position}', [OfferController::class, 'update'])->whereNumber('position')->middleware('throttle:notes');
        Route::get('/notes', [NoteController::class, 'index']);
        Route::post('/notes', [NoteController::class, 'store'])->middleware('throttle:notes');
        Route::get('/operations/{operation}', [NoteController::class, 'show'])->whereUuid('operation');
    });
});
