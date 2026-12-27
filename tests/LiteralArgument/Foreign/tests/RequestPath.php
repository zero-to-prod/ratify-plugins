<?php

namespace Acme\Shop\Tests;

use Acme\Shop\Presentation\Urls\Storefront;
use Illuminate\Foundation\Testing\TestCase;

final readonly class RequestPath
{
    public function violation(TestCase $test): void
    {
        $test->get('/basket');
    }

    public function clean(TestCase $test): void
    {
        $test->get(Storefront::basket->link());
    }
}
