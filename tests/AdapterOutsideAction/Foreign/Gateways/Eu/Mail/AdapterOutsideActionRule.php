<?php

namespace Acme\Shop\Gateways\Eu\Mail;

use Illuminate\Support\Facades\Http;

final readonly class AdapterOutsideActionRule
{
    public function clean(MailGateway $MailGateway): void
    {
        $MailGateway->send('a');
        Http::get('url');
    }
}
