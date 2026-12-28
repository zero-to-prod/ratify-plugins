<?php

namespace Fixtures\NoArrayShapeRule;

function shapes(mixed $value): void
{
    /** @var array{a: int} $value */ // report
    /** @var ?object{a: int} $value */ // report
    /** @var array<string, int> $value */
    $value;
}
