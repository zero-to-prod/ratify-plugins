<?php

namespace Acme\Actions;

function positional(string $name): void
{
    str_ends_with($name, '/');
    !\str_ends_with(trim($name, ' '), "/");
}

?>
-----
<?php

namespace Acme\Actions;

use Acme\Values\FolderNameValue;

function positional(string $name): void
{
    FolderNameValue::matches($name);
    !FolderNameValue::matches(trim($name, ' '));
}

?>
