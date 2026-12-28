<?php

namespace Acme\Shop\Domain\UseCases;

final readonly class ForbiddenComment
{
    public function violation(): void
    {
        // FIXME before the sale.
    }

    public function clean(): void
    {
        // TODO is allowed here.
    }
}
