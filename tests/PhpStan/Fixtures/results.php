<?php

namespace Fixtures\Results;

function make(): array
{
    return [];
}

function take(int $value = 0, int ...$more): void
{
    take(random_int(1, 2));
    take($value); // report
    take(value: intdiv(1, 1)); // report
}
