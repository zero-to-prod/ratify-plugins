<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Domain\Records\Product;
use Acme\Shop\Fields\ProductField;

final readonly class SourceKeyRule
{
    public function violation(): Product
    {
        return Product::from(['title' => 'a']);
    }

    public function clean(string $key): Product
    {
        return Product::from([ProductField::title->value => 'a', $key => 'b']);
    }
}
