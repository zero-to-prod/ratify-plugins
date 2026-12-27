<?php

namespace Fixtures\RequestModelRule;

use Acme\Fixture\Http\Requests\FooRequest;

function build(array $input): void
{
    FooRequest::from($input); // report
    FooRequest::of($input); // report
    new FooRequest; // report
    FooRequest::sent();
    new class {};
    // Another library's class.
    new ServerRequest('GET', '/');
}
