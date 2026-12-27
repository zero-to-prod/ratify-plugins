<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Gateways\Eu\Mail\MailGateway;
use Acme\Shop\Persistence\Tables\Invoice;
use Acme\Shop\Support\Printer;
use Illuminate\Support\Facades\Http;

final readonly class AdapterOutsideActionRule
{
    public function violation(MailGateway $MailGateway): void
    {
        $MailGateway->send('a');
        Http::get('url');
        Invoice::query()->first();
    }

    public function clean(): void
    {
        Printer::print('a');
        file_get_contents('a');
    }
}
