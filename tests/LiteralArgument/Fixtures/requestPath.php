<?php

namespace Fixtures\RequestPaths;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\json;

function request(TestCase $test, TestCase $TestCase, Collection $Collection, PendingRequest $PendingRequest, string $id, string $path): void
{
    $test->get('/buckets'); // report
    test()->get('/buckets'); // report
    $test->patchJson('/links/'.$id); // report
    $test->delete("/links/$id"); // report
    $TestCase->withHeaders([])->head('/buckets'); // report
    $TestCase->json('GET', '/buckets'); // report
    $TestCase->call('GET', uri: '/buckets'); // report
    get('/buckets'); // report
    json('GET', '/buckets'); // report
    $test->get($path);
    $test->get('name');
    $Collection->get('/name');
    $PendingRequest->get('/buckets');
    Route::middleware('web')->get('/buckets'); // report
}
