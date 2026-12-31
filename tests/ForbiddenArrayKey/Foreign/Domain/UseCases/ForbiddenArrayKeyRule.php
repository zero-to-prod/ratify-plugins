<?php

namespace Acme\Shop\Domain\UseCases;

final readonly class ForbiddenArrayKeyRule
{
    public function run(array $values): array
    {
        return ['key' => $values];
    }
}
