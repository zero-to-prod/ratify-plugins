<?php

namespace Fixtures\RouteRegistrationRuleAny;

use Acme\Fixture\Http\Controllers\ShowOrderController;
use Acme\Fixture\Routes\Api;
use Illuminate\Support\Facades\Route;

function register(): void
{
    Route::get(Api::orders->value, ShowOrderController::class);
    Route::get(Api::orders->value, [ShowOrderController::class, 'index']);
    Route::get(Api::orders->value, fn (): int => 1);
    Route::middleware('web');
    Route::get(Api::orders->value, 'ShowOrderController@index'); // report
    Route::get('/orders', fn (): int => 1); // report
    Route::has('orders'); // report
}
