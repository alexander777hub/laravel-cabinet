<?php

use App\Http\Controllers\NoteController;
use App\Http\Controllers\OrderController;
use App\Http\Middleware\Demo;
use App\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(Demo::class)->group(function () {
    Route::get('/orders/{number?}', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'write'])->middleware('throttle:notes');
    Route::match(['patch', 'delete'], '/orders/{order:number}', [OrderController::class, 'write'])->middleware('throttle:notes');
    Route::get('/', function (Request $request) {
        $order = $request->attributes->get('order');
        $scenario = $request->string('scenario', 'processing')->toString();
        $offer = Offer::make($order->details, $scenario);

        return view('cabinet', $offer + ['stages' => Offer::STAGES, 'scenario' => array_keys(Offer::STAGES)[$offer['step']]]);
    });
    Route::get('/invoice', fn (Request $request) => $request->boolean('preview')
        ? response()->file(base_path('invoice-demo.pdf'))
        : response()->download(base_path('invoice-demo.pdf'), 'DEMO-853933.pdf'));
    Route::get('/notes', [NoteController::class, 'index']);
    Route::post('/notes', [NoteController::class, 'store'])->middleware('throttle:notes');
    Route::get('/operations/{operation}', [NoteController::class, 'show'])->whereUuid('operation');
});
