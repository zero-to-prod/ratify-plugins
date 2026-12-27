<?php

namespace Acme\Shop\Boot;

final readonly class NoConfig
{
    public function clean(): void
    {
        config('app.name');
    }
}
