<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Props\OrderProps;
use Acme\Fixture\Http\Responses\OrderResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

// A closure, as a declared function would be part of the namespace for any arch test run after this is loaded.
$answer = function (OrderResponse $OrderResponse, OrderProps $OrderProps, array $body, object $FooResponse, Builder $Builder, int $status): mixed {
    response()->json($OrderResponse);
    response()->json($OrderResponse->toArray(), $status);
    response()->json($OrderResponse->id);
    response()->json($OrderProps);
    response()->json(OrderResponse::from([])->toArray());
    response()->json(status: 200, data: $OrderResponse);
    new JsonResponse($OrderResponse);
    response()->json($body); // report
    response()->json(); // report
    response()->json($FooResponse); // report
    Response::json($body); // report
    \Response::json($body); // report
    new JsonResponse($body); // report
    response()->json($OrderResponse, 200, ['a' => 'b']); // report
    response()->json($OrderResponse, $status, ['a' => 'b']); // report
    response()->json($OrderResponse, headers: ['a' => 'b']); // report

};
