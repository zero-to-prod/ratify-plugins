<?php

namespace Acme\Shop\Support;

/** A way out of this project that Laravel does not have. */
final class Printer
{
    public static function print(string $text): void {}

    public static function choose(string $tray): void {}
}
