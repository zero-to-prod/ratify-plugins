<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use InvalidArgumentException;
use PHPStan\Type\Type;

/** The built-in types that a rule may be given by name. */
final readonly class BuiltIn
{
    private const array names = ['scalar', 'bool', 'int', 'float', 'string', 'null', 'void'];

    /** @throws InvalidArgumentException when it is not one, as nothing would be of it */
    public static function assert(string $name): void
    {
        in_array($name, self::names, true) || throw new InvalidArgumentException("$name is not a built-in type. There are ".implode(', ', self::names).'.');
    }

    public static function is(Type $Type, string $name): bool
    {
        return match ($name) {
            'scalar' => $Type->isScalar()->yes(),
            'bool' => $Type->isBoolean()->yes(),
            'int' => $Type->isInteger()->yes(),
            'float' => $Type->isFloat()->yes(),
            'string' => $Type->isString()->yes(),
            'null' => $Type->isNull()->yes(),
            'void' => $Type->isVoid()->yes(),
            default => false,
        };
    }
}
