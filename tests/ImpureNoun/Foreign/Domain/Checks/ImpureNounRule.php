<?php

namespace Acme\Shop\Domain\Checks;

use Acme\Shop\Support\Clock;

final readonly class ImpureNounRule
{
    public function violation(Printing $Printing): void
    {
        time();
        $Printing->print();
        gethostname();
    }

    public function clean(Clock $Clock): void
    {
        $Clock->read();
        trim('a');
    }
}
