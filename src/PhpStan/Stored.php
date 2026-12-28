<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use RuntimeException;

/** An object of the definition, such as a selector, which the settings of PHPStan hold as the text that restore() makes it from. */
final readonly class Stored
{
    public static function text(object $Object): string
    {
        return base64_encode(serialize($Object));
    }

    public static function restore(string $text): object
    {
        $Object = unserialize((string) base64_decode($text, true));

        return is_object($Object) ? $Object : throw new RuntimeException('An object of the definition cannot be restored.');
    }
}
