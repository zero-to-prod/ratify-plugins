<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Support\Record;

final readonly class ClassNameStringRule
{
    public function violation(): string
    {
        return 'Acme\Shop\Support\Record'; // report
    }

    public function clean(): array
    {
        return [Record::class, 'Acme\Shop\Support\Missing', 'Acme\Shop', 'Record'];
    }
}
