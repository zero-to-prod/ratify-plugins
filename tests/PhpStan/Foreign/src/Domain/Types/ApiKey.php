<?php

namespace Acme\Shop\Domain\Types;

use SensitiveParameterValue;

final readonly class ApiKey
{
    public function __construct(private SensitiveParameterValue $key) {}

    public function expose(): string
    {
        return $this->key->getValue();
    }

    public function reveal(): string
    {
        return '****';
    }
}
