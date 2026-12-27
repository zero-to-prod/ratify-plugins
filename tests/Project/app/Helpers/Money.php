<?php

namespace Acme\Fixture\Helpers;

/** A class that is pure, outside the folders that are held to it. */
final readonly class Money
{
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
