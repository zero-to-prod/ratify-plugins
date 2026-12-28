<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionCallableNode;
use PHPStan\Node\MethodCallableNode;
use PHPStan\Node\StaticMethodCallableNode;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * A call of any form: of a function, a method or a static method, each of them also as `foo(...)`, and `new`.
 *
 * `new Foo` calls `__construct` on Foo, and `$Foo()` calls `__invoke` on what `$Foo` holds.
 */
final readonly class Call
{
    /**
     * @param  Expr\CallLike  $Node  as it is written, which for `foo(...)` is not the node that PHPStan gives a rule
     * @param  Expr|Name|null  $on  null for a function, and for a class without a name
     * @param  string|null  $name  null when it is only known when run. Compare it with is(), as PHP ignores its case
     */
    private function __construct(public Expr\CallLike $Node, public Expr|Name|null $on, public ?string $name, private Scope $Scope) {}

    /** For a rule that is given its nodes by PHPStan. It has to listen for Expr, as `foo(...)` is no CallLike there. */
    public static function visited(Node $Node, Scope $Scope): ?self
    {
        // PHPStan gives `?->` a second time, as a `->`.
        return $Node instanceof Expr\NullsafeMethodCall ? null : self::of($Node, $Scope);
    }

    /** For a node that a rule found by itself. */
    public static function of(Node $Node, Scope $Scope): ?self
    {
        // @phpstan-ignore phpstanApi.instanceofAssumption, phpstanApi.instanceofAssumption, phpstanApi.instanceofAssumption
        if ($Node instanceof FunctionCallableNode || $Node instanceof MethodCallableNode || $Node instanceof StaticMethodCallableNode) {
            $Node = $Node->getOriginalNode();
        }

        if ($Node instanceof Expr\FuncCall) {
            return $Node->name instanceof Name
                ? new self($Node, null, $Node->name->toString(), $Scope)
                : new self($Node, $Node->name, '__invoke', $Scope);
        }

        if ($Node instanceof Expr\New_) {
            return new self($Node, $Node->class instanceof Node\Stmt\Class_ ? null : $Node->class, '__construct', $Scope);
        }

        if ($Node instanceof Expr\MethodCall || $Node instanceof Expr\NullsafeMethodCall || $Node instanceof Expr\StaticCall) {
            return new self($Node, $Node instanceof Expr\StaticCall ? $Node->class : $Node->var, $Node->name instanceof Identifier ? $Node->name->toString() : null, $Scope);
        }

        return null;
    }

    /**
     * The calls on whose results this one is made, through any methods, properties and elements, the nearest first.
     *
     * @return list<self>
     */
    public function receivers(): array
    {
        $receivers = [];
        $Expr = $this->on;

        while ($Expr instanceof Expr) {
            $Call = self::of($Expr, $this->Scope);

            if ($Call !== null) {
                $receivers[] = $Call;
                $Expr = $Call->on;
            } else {
                $Expr = $Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch || $Expr instanceof Expr\ArrayDimFetch || $Expr instanceof Expr\StaticPropertyFetch
                    ? ($Expr instanceof Expr\StaticPropertyFetch ? null : $Expr->var)
                    : null;
            }
        }

        return $receivers;
    }

    /** Whether the function or method is one of these, written in any case. */
    public function is(string ...$names): bool
    {
        return $this->name !== null && in_array(strtolower($this->name), array_map(strtolower(...), $names), true);
    }

    /** The type it is made on, without null. */
    public function Type(): ?Type
    {
        if ($this->on instanceof Name) {
            return new ObjectType($this->Scope->resolveName($this->on));
        }

        return $this->on === null ? null : TypeCombinator::removeNull($this->Scope->getType($this->on));
    }

    /** @return list<string> the classes that may be, of which a union has several */
    public function classes(): array
    {
        return $this->Type()?->getObjectClassNames() ?? [];
    }

    /** The argument at the position, or with one of the names. */
    public function argument(int $position, string ...$names): ?Expr
    {
        foreach (array_values(Syntax::args($this->Node)) as $index => $Arg) {
            if ($Arg->name === null ? $index === $position : in_array($Arg->name->toString(), $names, true)) {
                return $Arg->value;
            }
        }

        return null;
    }

    /**
     * Whether the names list the method, in any case. `with*` lists each that begins so, and `!withCookie` takes one out.
     *
     * @param  array<string>  $names
     */
    public static function names(array $names, string $method): bool
    {
        return self::lists($names, $method) && ! self::excludes($names, $method);
    }

    /** @param  array<string>  $names */
    public static function lists(array $names, string $method): bool
    {
        return array_any($names, fn (string $name): bool => ! str_starts_with($name, '!') && fnmatch(strtolower($name), strtolower($method)));
    }

    /** @param  array<string>  $names */
    public static function excludes(array $names, string $method): bool
    {
        return array_any($names, fn (string $name): bool => str_starts_with($name, '!') && fnmatch(strtolower(substr($name, 1)), strtolower($method)));
    }
}
