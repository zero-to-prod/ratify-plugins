<?php

namespace Tests\PhpStan\Fixtures;

/** Another enum than the layers, with a case of the same name. */
enum OtherLayer: string
{
    case rules = 'Acme\Data';
}
