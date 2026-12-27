<?php

namespace Acme\Fixture\Http\Controllers;

use Acme\Fixture\Http\Responses\OrderResponse;

final readonly class ShowOrderController
{
    public function __invoke(int $id): OrderResponse
    {
        return OrderResponse::from(['id' => $id]);
    }
}
