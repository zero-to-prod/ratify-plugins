<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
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

    /** Whether it may be made on one of these or a class of theirs. A facade is also known by its global alias. */
    public function isOn(string ...$classes): bool
    {
        return array_any($this->classes(), fn (string $on): bool => array_any(
            $classes,
            fn (string $class): bool => ($this->on instanceof Name && Syntax::isFacade($on, $class)) || new ObjectType($class)->isSuperTypeOf(new ObjectType($on))->yes(),
        ));
    }

    /**
     * Whether it is one of these: a function by its name, and methods by their class, as names() takes them.
     *
     * `*` is every method but not `new`, which has to be written as `__construct`, as making a thing is not yet using it.
     *
     * `['session', Request::class => ['session', 'getSession'], Session::class => ['*']]`
     *
     * @param  array<int|string, string|list<string>>  $calls
     */
    public function isOneOf(array $calls): bool
    {
        return array_any($calls, fn (string|array $names, int|string $class): bool => is_int($class)
            ? $this->on === null && $this->is(...(array) $names)
            : $this->on !== null
                && self::names($this->Node instanceof Expr\New_ ? array_diff((array) $names, ['*']) : (array) $names, (string) $this->name)
                && $this->isOn($class));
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
     * What it gives to the argument that some calls take, or null when it is none of them.
     *
     * A function has the position of the argument, and a class has one for each method: `['inertia' => 1, Inertia::class => ['render' => 1]]`.
     * With null it is any argument. With `values` it is what an array holds that is written first, as in `session([key => value])`, and a
     * position takes such an array as well, as in `put([key => value])`.
     *
     * @param  array<string, int|'values'|null|array<string, int|'values'|null>>  $calls
     * @param  list<string>  $names  of the argument, for a call that gives it by name
     * @return list<Expr>|null
     */
    public function given(array $calls, array $names): ?array
    {
        foreach ($calls as $on => $positions) {
            foreach (is_array($positions) ? $positions : [$on => $positions] as $name => $position) {
                if ($this->isOneOf(is_array($positions) ? [$on => [$name]] : [$name])) {
                    return $this->givenAt($position, $names);
                }
            }
        }

        return null;
    }

    /**
     * @param  int|'values'|null  $position
     * @param  list<string>  $names
     * @return list<Expr>
     */
    private function givenAt(int|string|null $position, array $names): array
    {
        if ($position === null) {
            return array_values(array_map(fn (Arg $Arg): Expr => $Arg->value, Syntax::args($this->Node)));
        }

        $First = $position === 0 ? null : $this->argument(0);

        if ($First instanceof Expr\Array_) {
            return array_values(array_map(fn (ArrayItem $ArrayItem): Expr => $ArrayItem->value, $First->items));
        }

        $Given = is_int($position) ? $this->argument($position, ...$names) : null;

        return $Given === null ? [] : [$Given];
    }

    /**
     * Whether the names list the method, in any case. `with*` lists each that begins so, and `!withCookie` takes one out.
     *
     * @param  array<string>  $names
     */
    public static function names(array $names, string $method): bool
    {
        $matches = fn (string $name): bool => fnmatch(strtolower(ltrim($name, '!')), strtolower($method));
        $isExcluded = fn (string $name): bool => str_starts_with($name, '!');

        return array_any($names, fn (string $name): bool => ! $isExcluded($name) && $matches($name))
            && ! array_any($names, fn (string $name): bool => $isExcluded($name) && $matches($name));
    }
}
