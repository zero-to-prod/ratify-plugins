<?php

namespace Fixtures\RoutePathFix;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

function register(Router $router, object $test): void
{
    Route::get('/checkout', UpController::class);
    Route::middleware('web')->post('/orders', BucketsController::class);
    Route::get('/nowhere', NowhereController::class);
    $router->get('/customers');
    $test->get('/orders');
}
