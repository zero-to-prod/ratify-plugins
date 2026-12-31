<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\TypeCombinator;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * A value of one of these enums, and nothing else: `Enum::case->value`, or `->value` of a variable whose type is the enum.
 * A string literal, a case without its value, or a value of another enum is refused, so one enum names every value.
 */
final readonly class BeValueOf implements Checked
{
    /**
     * @param  list<class-string<BackedEnum>>  $enums  those that hold the values
     *
     * @throws InvalidArgumentException when there is no enum
     */
    public function __construct(private array $enums)
    {
        $enums !== [] || throw new InvalidArgumentException('BeValueOf has no enum, so nothing would pass.');
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        $this->Cases();
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        if (! $Expr instanceof Expr\PropertyFetch
            || ! $Expr->name instanceof Identifier
            || $Expr->name->toString() !== 'value'
        ) {
            return false;
        }

        $var = $Expr->var;

        if ($var instanceof Expr\ClassConstFetch && $var->class instanceof Name) {
            return in_array($Scope->resolveName($var->class), $this->enums, true);
        }

        $classes = TypeCombinator::removeNull($Scope->getType($var))->getObjectClassNames();

        return $classes !== [] && array_all($classes, fn (string $class): bool => in_array($class, $this->enums, true));
    }

    public function replacements(Expr $Expr): array
    {
        $Case = $Expr instanceof String_ ? $this->Cases()->expressionOf($Expr->value) : null;

        return $Case === null ? [] : [[$Expr, $Case]];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beValueOf' => $this->enums];
    }

    private function Cases(): EnumCases
    {
        return new EnumCases(array_fill_keys($this->enums, null));
    }
}
