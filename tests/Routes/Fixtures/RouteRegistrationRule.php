<?php

namespace Fixtures\RouteRegistrationRule;

use Acme\Fixture\Http\Controllers\ShowOrderController;
use Acme\Fixture\Routes\Api;
use Illuminate\Support\Facades\Route;

function register(): void
{
    Route::get(Api::orders->value, ShowOrderController::class);
    Route::query(Api::orders->value, ShowOrderController::class);
    Route::get('/orders', ShowOrderController::class); // report
    Route::get(Api::orders->value.'/new', ShowOrderController::class); // report
    Route::get(Api::orders->value, [ShowOrderController::class, 'index']); // report
    Route::get(Api::orders->value, fn (): int => 1); // report
    Route::get(Api::orders->value, ElsewhereController::class); // report
    Route::resource('orders', ShowOrderController::class); // report
    Route::has('orders');
}
