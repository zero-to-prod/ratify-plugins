<?php

namespace Fixtures\HeaderModelFix;

use Acme\Fixture\Http\Headers\FooHeader;

function renamed(object $Request): string
{
    $Header = FooHeader::from($Request->header());

    return $Header->name."$Header->name".implode(array_map(fn (string $part): string => $part.$Header->name, []))
        .(function () use ($Header): string {
            return $Header->name;
        })();
}

function taken(object $Request, string $FooHeader): void
{
    $Header = FooHeader::from($Request->header());
}

function twoForOneName(object $Request): void
{
    $First = FooHeader::from($Request->header());
    $Second = FooHeader::from($Request->header());
}

function parameter(object $Request, ?object $Header): void
{
    $Header = FooHeader::from($Request->header());
}

function writtenAgain(object $Request): void
{
    $Header = FooHeader::from($Request->header());
    $Header = null;
}

function byName(object $Request): array
{
    $Header = FooHeader::from($Request->header());

    return compact('Header');
}

function ownVariable(object $Request): void
{
    $Header = FooHeader::from($Request->header());
    (function (): void {
        $Header = 1;
    })();
}

function notFromTheBag(): void
{
    $Header = FooHeader::from([]);
}
