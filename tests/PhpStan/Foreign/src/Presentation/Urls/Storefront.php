<?php

namespace Acme\Shop\Presentation\Urls;

enum Storefront: string
{
    case basket = '/basket';
    case product = '/products/{sku}';

    public function link(): string
    {
        return $this->value;
    }
}
