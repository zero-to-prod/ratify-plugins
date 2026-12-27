<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Presentation\Pages\Basket;
use Acme\Shop\Presentation\Pages\Unmarked;
use Inertia\Inertia;

final readonly class Page
{
    public function violation(Unmarked $Unmarked): void
    {
        Inertia::render('Basket', $Unmarked);
        inertia('Basket', ['a' => 1]);
    }

    public function clean(Basket $Basket): void
    {
        Inertia::render('Basket', $Basket->all());
        Inertia::render('Basket');
    }
}
