<?php

namespace Acme\Shop\Domain\UseCases;

use Illuminate\Support\Facades\Log;

final readonly class ForbiddenClass
{
    public function violation(): void
    {
        Log::info('a');
    }
}
