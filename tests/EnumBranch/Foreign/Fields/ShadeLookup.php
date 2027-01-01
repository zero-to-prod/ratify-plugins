<?php

namespace Acme\Shop\Fields;

enum Shade: string
{
    case light = 'light';
    case dark = 'dark';
}

final readonly class ShadeLookup
{
    public function lookup(Shade $Shade): string
    {
        return $Shade === Shade::light ? 'pale' : ($Shade === Shade::dark ? 'deep' : 'none');
    }

    public function check(Shade $Shade): bool
    {
        return $Shade === Shade::light;
    }
}
