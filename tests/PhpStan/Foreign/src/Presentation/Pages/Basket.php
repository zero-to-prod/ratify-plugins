<?php

namespace Acme\Shop\Presentation\Pages;

use Acme\Shop\Support\Record;
use Acme\Shop\Support\Typed;

#[Typed]
final class Basket extends Record
{
    /** @return array<string, mixed> */
    public function all(): array
    {
        return [];
    }
}
