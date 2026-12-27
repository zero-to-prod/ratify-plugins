<?php

namespace Fixtures\NoMatchRule;

function decide(int $a): int
{
    return match ($a) { // report
        default => 1,
    };
}
