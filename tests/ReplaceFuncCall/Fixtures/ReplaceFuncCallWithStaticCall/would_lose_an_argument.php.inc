<?php

namespace Acme\Actions;

const SLASH = '/';

function wouldLose(string $name, array $list, array $arguments): array
{
    return [
        in_array(1, $list),
        in_array(1, $list, false),
        json_encode(value: $list, depth: 5),
        str_ends_with(...$arguments),
        str_ends_with($name, SLASH),
        str_ends_with($name, DIRECTORY_SEPARATOR),
        str_ends_with($name, "/$name"),
    ];
}

?>
