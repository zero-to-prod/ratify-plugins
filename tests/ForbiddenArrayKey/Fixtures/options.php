<?php

namespace Acme\Fixture\Fixtures\ForbiddenArrayKeyOptions;

final class Maker
{
    /** @param  array<string, mixed>  $values */
    public static function make(array $values): array
    {
        return $values;
    }
}

function make(): array
{
    Maker::make(['key' => 1]); // report
    $values = ['key' => 2];
    $values['key'] = 3; // report
    return ['key' => 4];
}
