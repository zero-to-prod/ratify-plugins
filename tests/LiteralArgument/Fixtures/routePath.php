<?php

namespace Fixtures\RoutePaths;

use Acme\Fixture\Routes\Api;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

function register(Router $router, Collection $Collection, string $id): void
{
    Route::prefix('api'); // report
    Route::middleware('web')->post('/buckets'); // report
    $router->get('/buckets'); // report
    $router->view("/$id"); // report
    $router->get(Api::orders->value);
    $Collection->get('name');
}

function joined(Router $router, string $id): void
{
    $router->get('/a/'.$id); // report
    $router->get(Api::orders->value.'/new'); // report
    $router?->get('/buckets'); // report
    $router->match(['GET'], '/buckets'); // report
    \Route::any('/x'); // report
    $router->get(...);
}
