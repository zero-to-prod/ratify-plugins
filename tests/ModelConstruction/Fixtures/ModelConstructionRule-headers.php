<?php

namespace Fixtures\HeaderModelRule;

use Acme\Fixture\Http\Headers\FooHeader;

function build(object $Request): object
{
    $FooHeader = FooHeader::from($Request->header());
    $Other = FooHeader::from($Request->header()); // report
    $FooHeader = FooHeader::from([]); // report
    $FooHeader = FooHeader::from(request()->header());
    $FooHeader = FooHeader::from($Request->header('a')); // report
    return FooHeader::from($Request->header()); // report
    new FooHeader; // report
}
