<?php

namespace Fixtures\Builders;

use Zerotoprod\DataModel\DataModel;

final class Dto
{
    use DataModel;

    public string $name;

    public function __construct(array $data = []) {}
}

function build(string $class): void
{
    Dto::FROM(['nmae' => 'a']); // report
    new Dto(['nmae' => 'a']); // report
    new Dto(['name' => 'a']);
    new Dto;
    $class::from(['nmae' => 'a']);
}
