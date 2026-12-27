<?php

namespace Acme\Shop\Domain\UseCases;

final readonly class ForbiddenSyntax
{
    public function violation(int $code): void
    {
        // FIXME before the sale.
        exit($code);
    }

    public function clean(int $code): int
    {
        // TODO is allowed here, and so is match.
        return match ($code) {
            default => 1,
        };
    }
}
