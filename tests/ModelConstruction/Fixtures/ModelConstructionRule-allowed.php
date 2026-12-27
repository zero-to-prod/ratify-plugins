<?php

namespace Fixtures\ModelConstructionAllowed;

use Acme\Fixture\Http\Requests\FooRequest;

// The class that may build one, named in the test.
final class Builder
{
    public function build(array $input): object
    {
        return FooRequest::from($input);
    }
}
