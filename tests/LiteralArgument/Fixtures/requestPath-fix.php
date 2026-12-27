<?php

namespace Fixtures\RequestPathFix;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Route;

function request(TestCase $test, string $id): void
{
    $test->get('/checkout');
    $test->getJson('/api/orders');
    $test->get('/orders');
    $test->get('/api/orders/{order}');
    $test->get('/links/'.$id);
    Route::middleware('web')->get('/checkout', UpController::class);
}
