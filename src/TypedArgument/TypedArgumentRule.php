<?php

namespace Zerotoprod\RatifyPlugins\TypedArgument;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\TypeCombinator;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * What some calls are given is a class of some folders, or what is read from one. It is told by the type, as a variable's name says nothing.
 *
 * A call without the argument passes.
 *
 * @implements NodeCheck<Expr\CallLike>
 */
final readonly class TypedArgumentRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $from  where the class may be from
     * @param  array<string, int|'values'|null|array<string, int|'values'|null>>  $calls  as Call::given() takes them
     * @param  list<string>  $parameters
     * @param  class-string|null  $attribute  what the class has to be marked with
     * @param  list<string>|null  $unwrap  the methods whose result may be given instead, or null for anything that is read from it
     *
     * @throws InvalidArgumentException when the attribute does not exist
     */
    public function __construct(
        private Places $Places,
        private ReflectionProvider $ReflectionProvider,
        private string $message,
        private array $from,
        private array $calls,
        private array $parameters = [],
        private ?string $attribute = null,
        private ?array $unwrap = null,
    ) {
        $attribute === null || $ReflectionProvider->hasClass($attribute) || throw new InvalidArgumentException("`attribute` names $attribute, which does not exist.");
    }

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        // Without a folder for them there is nothing to give instead.
        if (! array_any($this->from, $this->Places->has(...))) {
            return [];
        }

        $given = Call::visited($Node, $Scope)?->given($this->calls, $this->parameters) ?? [];

        return array_all($given, fn (Expr $Expr): bool => $this->isTyped($Expr, $Scope)) ? [] : [new Finding($Node->getStartLine(), $this->message)];
    }

    private function isTyped(Expr $Expr, Scope $Scope): bool
    {
        $classes = TypeCombinator::removeNull($Scope->getType($Expr))->getObjectClassNames();

        if ($classes !== [] && array_all($classes, fn (string $class): bool => $this->Places->isIn($class, ...$this->from)
            && ($this->attribute === null || $this->ReflectionProvider->getClass($class)->getNativeReflection()->getAttributes($this->attribute) !== []))) {
            return true;
        }

        if ($Expr instanceof Expr\MethodCall || $Expr instanceof Expr\NullsafeMethodCall) {
            return ($this->unwrap === null || Call::of($Expr, $Scope)?->is(...$this->unwrap) === true) && $this->isTyped($Expr->var, $Scope);
        }

        return $this->unwrap === null && ($Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\NullsafePropertyFetch) && $this->isTyped($Expr->var, $Scope);
    }
}
