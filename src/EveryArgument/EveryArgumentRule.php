<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * What some calls are given is of a kind. In a chain, the first that is reported stands for those made on its result.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class EveryArgumentRule implements NodeCheck
{
    private CallList $CallList;

    /**
     * @internal
     *
     * @param  array<int|string, mixed>  $calls  as CallList takes them
     * @param  list<Argument>  $must  any one will do
     * @param  list<string>  $parameters
     * @param  list<string>  $mayMatchNothing
     */
    public function __construct(
        ReflectionProvider $ReflectionProvider,
        private Places $Places,
        array $calls,
        private array $must,
        private string $instead,
        private array $parameters = [],
        private bool $required = false,
        array $mayMatchNothing = [],
    ) {
        $this->CallList = new CallList($Places, $calls);
        $this->CallList->assertExist($ReflectionProvider, $mayMatchNothing);

        foreach ($must as $Argument) {
            $Argument instanceof Checked && $Argument->check($ReflectionProvider, $Places);
        }
    }

    public function getNodeType(): string
    {
        // Expr, as `foo(...)` is no CallLike there.
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);
        $Finding = $Call === null ? null : $this->finding($Call, $Node->getStartLine(), $Scope);

        if ($Call === null || $Finding === null || array_any($Call->receivers(), fn (Call $Receiver): bool => $this->finding($Receiver, 0, $Scope) !== null)) {
            return [];
        }

        return [$Finding];
    }

    private function finding(Call $Call, int $line, Scope $Scope): ?Finding
    {
        $Matched = $this->CallList->match($Call);

        if ($Matched === null) {
            return null;
        }

        $given = $this->given($Call, $Matched->position);

        if ($given === []) {
            return $this->required ? new Finding($line, $this->instead) : null;
        }

        $Wrong = array_find($given, fn (Expr $Expr): bool => ! $this->isAccepted($Expr, $Scope));

        return $Wrong === null ? null : new Finding($line, $this->instead, replacements: $this->replacements($Wrong, $Scope));
    }

    /**
     * @param  int|'values'|array{int, 'values'}|null  $position
     * @return list<Expr> what is given at the position
     */
    private function given(Call $Call, int|string|array|null $position): array
    {
        if ($position === null) {
            return array_values(array_map(fn (Arg $Arg): Expr => $Arg->value, Syntax::args($Call->Node)));
        }

        if ($position === 'values' || is_array($position)) {
            $First = $Call->argument(0);

            if ($First instanceof Expr\Array_) {
                return array_values(array_map(fn (ArrayItem $ArrayItem): Expr => $ArrayItem->value, $First->items));
            }

            if ($position === 'values') {
                return [];
            }

            $position = $position[0];
        }

        $Given = $Call->argument((int) $position, ...$this->parameters);

        return $Given === null ? [] : [$Given];
    }

    private function isAccepted(Expr $Expr, Scope $Scope): bool
    {
        return array_any($this->must, fn (Argument $Argument): bool => $Argument->accepts($Expr, $Scope, $this->Places));
    }

    /** @return list<array{Node, Node}> those of the first that has any */
    private function replacements(Expr $Expr, Scope $Scope): array
    {
        foreach ($this->must as $Argument) {
            $replacements = $Argument->replacements($Expr);

            // What replaces the whole argument has to pass, such as the class of a controller from the right place.
            if ($replacements !== [] && array_all($replacements, fn (array $pair): bool => $pair[0] !== $Expr || ($pair[1] instanceof Expr && $this->isReplacement($pair[1], $Scope)))) {
                return $replacements;
            }
        }

        return [];
    }

    /** A case that is written for a text is one by how it was found, and has no type to ask. */
    private function isReplacement(Expr $Expr, Scope $Scope): bool
    {
        return $Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\MethodCall || $this->isAccepted($Expr, $Scope);
    }
}
