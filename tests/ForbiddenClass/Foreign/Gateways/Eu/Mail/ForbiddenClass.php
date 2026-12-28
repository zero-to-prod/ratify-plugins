<?php

namespace Acme\Shop\Gateways\Eu\Mail;

use Illuminate\Support\Facades\Log;

final readonly class ForbiddenClass
{
    public function clean(): void
    {
        Log::info('a');
    }
}
