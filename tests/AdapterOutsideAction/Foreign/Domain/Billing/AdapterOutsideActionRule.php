<?php

namespace Acme\Shop\Domain\Billing;

use Acme\Shop\Support\Printer;

final readonly class AdapterOutsideActionRule
{
    public function violation(): void
    {
        Printer::print('a');
        readline('a');
    }

    public function clean(): void
    {
        Printer::choose('a');
    }
}
