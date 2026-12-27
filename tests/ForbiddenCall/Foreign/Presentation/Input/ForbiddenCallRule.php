<?php

namespace Acme\Shop\Presentation\Input;

use Illuminate\Http\Request;

// Clean, as this layer reads the request.
final readonly class ForbiddenCallRule
{
    public function clean(Request $Request): void
    {
        $Request->get('sku');
    }
}
