<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Presentation\Output\Order;
use Illuminate\Log\LogManager;

final readonly class LogContext
{
    public function violation(LogManager $LogManager): void
    {
        $LogManager->info('order', ['a' => 1]);
    }

    public function clean(LogManager $LogManager, Order $Order): void
    {
        $LogManager->info('order', $Order->toArray());
        $LogManager->info('order');
    }
}
