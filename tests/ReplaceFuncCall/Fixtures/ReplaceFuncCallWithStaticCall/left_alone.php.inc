<?php

namespace Acme\Actions;

function leftAlone(string $name): void
{
    str_ends_with($name, '.md');
    str_starts_with($name, '/');
    str_ends_with('/', $name);
    str_ends_with(...);
}

?>
