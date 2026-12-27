<?php

namespace Acme\Shop\Presentation\Urls;

// Without a method that gives the path to request.
enum Partner: string
{
    case orders = '/partner/orders';
}
