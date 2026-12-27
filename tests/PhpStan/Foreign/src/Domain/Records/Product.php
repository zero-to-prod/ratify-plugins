<?php

namespace Acme\Shop\Domain\Records;

use Acme\Shop\Fields\ProductField;
use Acme\Shop\Support\Field;
use Acme\Shop\Support\Record;

final class Product extends Record
{
    #[Field(ProductField::title)]
    public string $title;
}
