<?php

namespace Acme\Shop\Naming;

final readonly class NamedAfterTypeRule
{
    public function violation(Label $label): void {}

    public function clean(Label $Label): void {}
}
