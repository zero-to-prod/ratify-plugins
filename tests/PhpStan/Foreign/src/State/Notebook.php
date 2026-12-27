<?php

namespace Acme\Shop\State;

use Illuminate\Events\Dispatcher;
use Illuminate\Log\Context\Repository;

final readonly class Notebook
{
    public function open(): Repository
    {
        return new Repository(new Dispatcher);
    }

    public function writeLine(string $line): void {}

    public function writeNothing(): void {}
}
