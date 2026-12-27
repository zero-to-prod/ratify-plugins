<?php

namespace Acme\Fixture\Actions;

use Acme\Fixture\Rules\OrderIsPaidRule;

final readonly class ShowOrderAction
{
    public function __construct(private OrderIsPaidRule $OrderIsPaidRule) {}

    public function __invoke(int $due, int $paid): string
    {
        return ($this->OrderIsPaidRule)($due, $paid) ? 'paid' : 'due';
    }
}
