<?php

namespace Acme\Fixture\Integrations\Mail\Read;

use Acme\Fixture\Integrations\Mail\MailClient;

final readonly class FindMessageCall
{
    public function __construct(private MailClient $MailClient) {}

    /** @return list<string> */
    public function __invoke(): array
    {
        return $this->MailClient->send('GET');
    }
}
