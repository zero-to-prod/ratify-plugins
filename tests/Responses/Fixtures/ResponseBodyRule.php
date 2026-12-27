<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Props\OrderProps;
use Acme\Fixture\Http\Responses\OrderResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

// A closure, as a declared function would be part of the namespace for any arch test run after this is loaded.
$answer = function (OrderResponse $OrderResponse, OrderProps $OrderProps, array $body, object $FooResponse, Builder $Builder, int $status): mixed {
    response(['a' => 1]); // report
    response('', 204, ['a' => 1]); // report
    response()->json($OrderResponse, 200, ['a' => 'b']); // report
    response()->json($OrderResponse, $status, ['a' => 'b']); // report
    response()->json($OrderResponse, headers: ['a' => 'b']); // report
    response()->noContent()->header('a', 'b'); // report
    response()->json(); // report
    $Builder->paginate(100, ['id']);

    return ['a' => 1]; // report
};

$answerer = new class
{
    public function answer(): array
    {
        return $this->helper() ?: ['a' => 1];
    }

    public function loose(): array
    {
        return ['a' => 1]; // report
    }

    public function wraps(): object
    {
        array_map(function (): array {
            return ['a' => 1];
        }, []);

        return response()->json(...); // report
    }

    private function helper(): array
    {
        return ['a' => 1];
    }
};
