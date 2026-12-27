<?php

namespace Fixtures\ModelConstructionCamelCase;

use Acme\Inside\FooHeader;
use Acme\Outside;

function renamed(object $Request): object
{
    $Header = FooHeader::from($Request->header());

    return $Header;
}

function twoForOneName(object $Request): void
{
    $First = FooHeader::from($Request->header());
    $Second = Outside\FooHeader::from([]);
}
