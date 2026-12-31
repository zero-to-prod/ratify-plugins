<?php

namespace Acme\Fixture\Fixtures\ForbiddenArrayKey;

use Acme\Fixture\Enums\CacheKey;

final class Keys
{
    /** @param  array<string, mixed>  $values */
    public static function from(array $values): self
    {
        return new self;
    }
}

function access(array &$values): void
{
    $values[CacheKey::exchangeRates->value] = 1;
    $values['key'] = 2; // report
    $values[0] = 3;
}

function builders(): void
{
    Keys::from([CacheKey::exchangeRates->value => 1]);
    Keys::from(['key' => 1]); // report
    Keys::from([0 => 1, 'other' => 2]); // report
}

function dynamic(object $values, string $method): void
{
    $values->$method(['key' => 1]);
}

function returns(): array
{
    return [CacheKey::exchangeRates->value => 1];
}

function returnsLiteral(): array
{
    return ['key' => 1]; // report
}
