<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Domain\Types\ApiKey;
use Acme\Shop\Domain\Types\Phone;

final readonly class RevealRule
{
    public function violation(ApiKey $ApiKey): string
    {
        return $ApiKey->expose();
    }

    public function clean(ApiKey $ApiKey, Phone $Phone): string
    {
        return $ApiKey->reveal().$Phone->expose();
    }
}
