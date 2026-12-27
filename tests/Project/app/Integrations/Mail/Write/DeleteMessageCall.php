<?php

namespace Acme\Fixture\Integrations\Mail\Write;

use Acme\Fixture\Integrations\Mail\MailClient;
use Acme\Fixture\Values\CredentialValue;
use Acme\Fixture\Values\MessageIdValue;

final readonly class DeleteMessageCall
{
    public function __construct(private MailClient $MailClient) {}

    public function __invoke(CredentialValue $Credential, MessageIdValue $MessageId): bool
    {
        return $this->MailClient->delete($Credential, MailClient::messageUrl($MessageId))->successful();
    }
}
