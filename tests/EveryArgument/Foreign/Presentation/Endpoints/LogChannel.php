<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\State\NoteKey;
use Illuminate\Log\LogManager;

final readonly class LogChannel
{
    public function violation(LogManager $LogManager): void
    {
        $LogManager->channel('audit');
    }

    public function clean(LogManager $LogManager): void
    {
        $LogManager->channel(NoteKey::traceId->value);
    }
}
