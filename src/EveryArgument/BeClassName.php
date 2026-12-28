<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\Ratify\Name as Named;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/** `Foo::class`, or `[Foo::class, 'method']` where a method may be named. */
final readonly class BeClassName implements Argument
{
    /** @var list<string> */
    private array $from;

    /**
     * @param  list<BackedEnum|string>  $from  where the class may be from. Anywhere without it
     * @param  bool  $orMethod  whether `[Foo::class, 'method']` will do. Without it, one that names `__invoke` is rewritten
     */
    public function __construct(array $from = [], private bool $orMethod = false)
    {
        $this->from = Named::all($from);
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        if ($this->orMethod && $Expr instanceof Expr\Array_ && count($Expr->items) === 2) {
            $Expr = $Expr->items[0]->value;
        }

        if (! $Expr instanceof Expr\ClassConstFetch || ! $Expr->class instanceof Name || ! $Expr->name instanceof Identifier || $Expr->name->toLowerString() !== 'class') {
            return false;
        }

        return $this->from === [] || $Places->isIn($Scope->resolveName($Expr->class), ...$this->from);
    }

    public function replacements(Expr $Expr): array
    {
        if ($this->orMethod || ! $Expr instanceof Expr\Array_ || count($Expr->items) !== 2) {
            return [];
        }

        [$Class, $Method] = [$Expr->items[0]->value, $Expr->items[1]->value];

        if (! $Method instanceof String_ || $Method->value !== '__invoke' || ! $Class instanceof Expr\ClassConstFetch || ! $Class->class instanceof Name) {
            return [];
        }

        // A node of its own, as the printer does not take one that is inside what it replaces.
        $Name = $Class->class->isSpecialClassName() ? new Name($Class->class->toString()) : new Name\FullyQualified($Class->class->toString());

        return [[$Expr, new Expr\ClassConstFetch($Name, 'class')]];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beClassName' => ['from' => $this->from, 'orMethod' => $this->orMethod]];
    }
}
