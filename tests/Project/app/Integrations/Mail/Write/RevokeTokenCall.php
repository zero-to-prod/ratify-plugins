<?php

namespace Acme\Fixture\Integrations\Mail\Write;

use Acme\Fixture\Integrations\Mail\MailClient;
use Acme\Fixture\Values\RefreshTokenValue;

final readonly class RevokeTokenCall
{
    public function __construct(private MailClient $MailClient) {}

    public function __invoke(RefreshTokenValue $RefreshToken): bool
    {
        return $this->MailClient->revoke($RefreshToken)->successful();
    }
}
