<?php

namespace Fixtures\ResponseModelRule;

use Acme\Fixture\Http\Responses\FooResponse;

function build(array $body, string $json): void
{
    $FooResponse = FooResponse::from([]);
    $Other = FooResponse::from([]);
    $FooResponse = FooResponse::from($body); // report
    new FooResponse; // report
    JsonResponse::from($body);
    new JsonResponse($json);
}
