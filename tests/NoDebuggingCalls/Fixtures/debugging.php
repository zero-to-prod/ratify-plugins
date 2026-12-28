<?php

namespace Acme\Fixture\Debugging;

// Each in a function of its own, as nothing is read after a call that never returns.
function one(mixed $value): void
{
    dd($value); // report
}

function two(mixed $value): void
{
    ddd($value); // report
}

function print_(mixed $value): void
{
    dump($value); // report
    ray($value); // report
    var_dump($value); // report
    trim('dd');
    exit; // report
}
