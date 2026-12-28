<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use InvalidArgumentException;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Type\TypeUtils;
use Zerotoprod\RatifyPlugins\PhpStan\BuiltIn;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/** A value of a built-in type, such as `scalar`. Of several that it may be, each is one of these. */
final readonly class BeOfType implements Argument
{
    /**
     * @param  list<string>  $types  `scalar`, `bool`, `int`, `float`, `string`, `null` or `void`
     *
     * @throws InvalidArgumentException when there is none, or one is not a built-in type
     */
    public function __construct(private array $types)
    {
        $types !== [] || throw new InvalidArgumentException('BeOfType has no type, so nothing would pass.');
        array_walk($types, BuiltIn::assert(...));
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        return array_all(TypeUtils::flattenTypes($Scope->getType($Expr)), fn ($Type): bool => array_any($this->types, fn (string $type): bool => BuiltIn::is($Type, $type)));
    }

    public function replacements(Expr $Expr): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beOfType' => $this->types];
    }
}
