<?php

namespace Acme\Shop\Gateways\Eu\Mail;

use Acme\Shop\Domain\Types\ApiKey;

final readonly class RevealRule
{
    public function clean(ApiKey $ApiKey): string
    {
        return $ApiKey->expose();
    }
}
