<?php

namespace Acme\Values;

final readonly class FolderNameValue
{
    public static function matches(string $name): bool
    {
        return str_ends_with($name, '/');
    }
}

?>
