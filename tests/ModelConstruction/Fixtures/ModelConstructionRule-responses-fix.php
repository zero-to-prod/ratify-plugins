<?php

namespace Fixtures\ResponseModelFix;

use Acme\Fixture\Http\Responses\FooResponse;
use Closure;

function renamed(): object
{
    $body = FooResponse::from(['name' => 1]);

    return $body;
}

function taken(): object
{
    $FooResponse = 1;
    $body = FooResponse::from([]);

    return $body;
}

function notFromAnArray(array $input): void
{
    $body = FooResponse::from($input);
    new FooResponse;
}

function captured(object $body): Closure
{
    return function () use ($body): void {
        $body = FooResponse::from([]);
    };
}

function documented(): object
{
    /** @var FooResponse $body */
    $body = FooResponse::from([]);

    return $body;
}

function writtenAgain(array $all): void
{
    $body = FooResponse::from([]);

    foreach ($all as $body) {
        echo $body;
    }
}
