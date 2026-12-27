<?php

namespace Acme\Shop\Gateways\Eu\Mail\Requests;

use Acme\Shop\Domain\Types\Money;
use Acme\Shop\Gateways\Eu\Mail\MailGateway;
use Acme\Shop\Support\Clock;
use Acme\Shop\Support\Document;

final readonly class ApiCallRuleClean
{
    public function __construct(private MailGateway $MailGateway, private Clock $Clock) {}

    public function handle(Money $Money): ?Document
    {
        $this->MailGateway->send($this->Clock->read());

        return null;
    }
}
