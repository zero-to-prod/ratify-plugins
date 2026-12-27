<?php

namespace Acme\Shop\Domain\UseCases;

use Illuminate\Http\JsonResponse;

// This layer does not answer requests, but builds what does.
final readonly class ResponseBodyRule
{
    public function violation(object $body): JsonResponse
    {
        return response()->json($body);
    }
}
