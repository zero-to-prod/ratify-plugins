<?php

namespace Acme\Fixture\Rules;

/** Whether the granted scopes, separated by spaces, give access to orders. */
final readonly class GrantsOrdersRule
{
    public function __invoke(string $scopes): bool
    {
        return in_array('orders', explode(' ', $scopes), true);
    }
}
