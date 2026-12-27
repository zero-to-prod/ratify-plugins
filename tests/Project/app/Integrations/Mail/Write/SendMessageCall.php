<?php

namespace Acme\Fixture\Integrations\Mail\Write;

use Acme\Fixture\Integrations\Mail\MailClient;

final readonly class SendMessageCall
{
    public function __construct(private MailClient $MailClient) {}

    /** @return list<string> */
    public function __invoke(): array
    {
        return $this->MailClient->send('POST');
    }
}
