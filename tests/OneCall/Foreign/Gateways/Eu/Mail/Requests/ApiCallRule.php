<?php

namespace Acme\Shop\Gateways\Eu\Mail\Requests;

use Acme\Shop\Gateways\Us\Mail\MailGateway;

// Its gateway is of another region, and it sends twice.
final readonly class ApiCallRule
{
    public function __construct(private MailGateway $MailGateway) {}

    // An object is none of the results.
    public function handle(string $to): object
    {
        $this->MailGateway->send($to);
        $this->MailGateway->send($to);

        return (object) ['to' => $to];
    }
}
