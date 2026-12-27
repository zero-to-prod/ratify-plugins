<?php

namespace Fixtures\RouteRegistrationFix;

use Acme\Fixture\Http\Controllers\ShowOrderController;
use Acme\Fixture\Routes\Api;
use Illuminate\Support\Facades\Route;

function register(): void
{
    Route::get(Api::orders->value, [ShowOrderController::class, '__invoke']);
    Route::get(Api::orders->value, [ShowOrderController::class, 'index']);
    Route::get('/orders', [ShowOrderController::class, '__invoke']);
    Route::match(['get'], Api::orders->value, [ShowOrderController::class, '__invoke']);
}
