<?php

namespace Acme\Shop\Persistence\Columns;

use Acme\Shop\Support\Stored;

#[Stored('shop_orders')]
enum OrderColumn: string
{
    case placedOn = 'placed_on';
    case note = 'note';
}
