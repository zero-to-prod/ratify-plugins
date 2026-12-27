<?php

namespace Acme\Shop\Domain\Types;

use SensitiveParameterValue;

final readonly class Phone
{
    public function __construct(private ?SensitiveParameterValue $number) {}

    public function expose(): string
    {
        return (string) $this->number?->getValue();
    }
}
