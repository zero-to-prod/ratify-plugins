<?php

namespace Acme\Shop\Persistence\Columns;

// Not a table, as nothing says so.
enum Sort: string
{
    case newest = 'newest_first';
}
