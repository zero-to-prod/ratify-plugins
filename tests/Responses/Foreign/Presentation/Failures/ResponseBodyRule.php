<?php

namespace Acme\Shop\Presentation\Failures;

use Acme\Shop\Presentation\Output\Order;
use Illuminate\Http\JsonResponse;

final readonly class ResponseBodyRule
{
    public function violation(object $body): JsonResponse
    {
        return response()->json($body);
    }

    public function clean(Order $Order): JsonResponse
    {
        // The headers are not one of the checks.
        return response()->json($Order, 200, ['X-Shop' => '1']);
    }
}
