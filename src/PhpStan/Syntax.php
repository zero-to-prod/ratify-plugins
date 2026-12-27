<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use UnitEnum;

/** What the syntax rules ask of a node. */
final readonly class Syntax
{
    /** The last part of a class name. */
    public static function basename(string $name): string
    {
        $parts = explode('\\', $name);

        return end($parts);
    }

    /**
     * @template T of Node
     *
     * @param  array<Node>  $nodes
     * @param  class-string<T>  $class
     * @return array<T>
     */
    public static function find(array $nodes, string $class): array
    {
        return new NodeFinder()->findInstanceOf($nodes, $class);
    }

    /** The name of the function or method called, when it is written out. */
    public static function called(Node $Node): ?string
    {
        if ($Node instanceof Expr\FuncCall) {
            return $Node->name instanceof Name ? $Node->name->toString() : null;
        }

        if ($Node instanceof Expr\MethodCall || $Node instanceof Expr\NullsafeMethodCall || $Node instanceof Expr\StaticCall) {
            return $Node->name instanceof Identifier ? $Node->name->toString() : null;
        }

        return null;
    }

    /**
     * The arguments of a call, and none for `foo(...)`.
     *
     * @return array<Arg>
     */
    public static function args(Expr\CallLike $CallLike): array
    {
        return $CallLike->isFirstClassCallable() ? [] : $CallLike->getArgs();
    }

    /** The class a static call or `new` names. */
    public static function className(Expr\StaticCall|Expr\New_ $Expr): ?string
    {
        return $Expr->class instanceof Name ? $Expr->class->toString() : null;
    }

    public static function isString(?Node $Node, string $value): bool
    {
        return $Node instanceof String_ && $Node->value === $value;
    }

    /** `Enum::case->value`, for a fix to write. */
    public static function caseValue(BackedEnum $BackedEnum): Expr\PropertyFetch
    {
        return new Expr\PropertyFetch(self::enumCase($BackedEnum), 'value');
    }

    /** `Enum::case`, for a fix to write. The class is imported when the file is printed. */
    public static function enumCase(UnitEnum $UnitEnum): Expr\ClassConstFetch
    {
        return new Expr\ClassConstFetch(new Name\FullyQualified($UnitEnum::class), $UnitEnum->name);
    }

    /** Whether the class is the facade, by its full name or its global alias. */
    public static function isFacade(?string $class, string $facade): bool
    {
        return $class === $facade || $class === self::basename($facade);
    }

    /**
     * What a text joined with `.` begins with, or the expression itself.
     *
     * @return ($Node is null ? null : Node)
     */
    public static function leftmost(?Node $Node): ?Node
    {
        while ($Node instanceof Expr\BinaryOp\Concat) {
            $Node = $Node->left;
        }

        return $Node;
    }

    /**
     * Refuses an option that is not a regular expression, which would otherwise match nothing without a word.
     *
     * @throws InvalidArgumentException
     */
    public static function assertPattern(string $pattern, string $option): void
    {
        if (@preg_match($pattern, '') === false) {
            throw new InvalidArgumentException("$option is not a regular expression: $pattern");
        }
    }
}
