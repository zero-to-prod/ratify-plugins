<?php

namespace Acme\Shop\Presentation\Endpoints;

// Clean, as only tests request the application.
final readonly class RequestPath
{
    public function clean(object $client): void
    {
        $client->get('/basket');
    }
}
