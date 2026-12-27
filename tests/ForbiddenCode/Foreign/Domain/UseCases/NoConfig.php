<?php

namespace Acme\Shop\Domain\UseCases;

final readonly class NoConfig
{
    public function violation(): void
    {
        config('app.name');
    }

    /** @param  array<string, string>  $options */
    public function clean(array $options): string
    {
        return $options['config'];
    }
}
