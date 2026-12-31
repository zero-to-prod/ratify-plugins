<?php

namespace Zerotoprod\RatifyPlugins\ExpectationArgument;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\EveryArgument\Argument;
use Zerotoprod\RatifyPlugins\EveryArgument\Checked;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * The arguments of mock expectations, as in `$logger->shouldReceive('info')->with('message', $context)`, are of a kind.
 *
 * @implements NodeCheck<Expr\MethodCall>
 */
final readonly class ExpectationArgumentRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<Argument>  $must  any one will do
     * @param  list<string>  $expectations
     * @param  list<string>  $parameters
     */
    public function __construct(
        ReflectionProvider $ReflectionProvider,
        private Places $Places,
        private array $must,
        private string $instead,
        private array $expectations = ['shouldReceive', 'shouldHaveReceived'],
        private string $with = 'with',
        private int|string|null $position = null,
        private int $minArguments = 0,
        private array $parameters = [],
    ) {
        foreach ($must as $Argument) {
            $Argument instanceof Checked && $Argument->check($ReflectionProvider, $Places);
        }
    }

    public function getNodeType(): string
    {
        return Expr\MethodCall::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if (! $Node->name instanceof Identifier
            || strtolower($Node->name->toString()) !== strtolower($this->with)
            || ! $this->isExpectation($Node)
        ) {
            return [];
        }

        $args = array_values(Syntax::args($Node));

        if (count($args) < $this->minArguments) {
            return [];
        }

        $given = $this->given($Node, $args, $Scope);

        if ($given === []) {
            return [];
        }

        $Wrong = array_find($given, fn (Expr $Expr): bool => ! $this->isAccepted($Expr, $Scope));

        return $Wrong === null
            ? []
            : [new Finding($Node->getStartLine(), $this->instead, replacements: $this->replacements($Wrong, $Scope))];
    }

    /**
     * @param  list<Arg>  $args
     * @return list<Expr>
     */
    private function given(Expr\MethodCall $MethodCall, array $args, Scope $Scope): array
    {
        if ($this->position === null) {
            return array_map(fn (Arg $Arg): Expr => $Arg->value, $args);
        }

        if ($this->position === 'last') {
            $last = $args === [] ? null : $args[count($args) - 1];

            return $last === null ? [] : [$last->value];
        }

        $Call = Call::of($MethodCall, $Scope);
        $Given = $Call?->argument((int) $this->position, ...$this->parameters);

        return $Given === null ? [] : [$Given];
    }

    private function isExpectation(Expr $Expr): bool
    {
        $names = array_map(strtolower(...), $this->expectations);

        while ($Expr instanceof Expr\MethodCall || $Expr instanceof Expr\StaticCall) {
            if ($Expr->name instanceof Identifier && in_array(strtolower($Expr->name->toString()), $names, true)) {
                return true;
            }

            $Expr = $Expr instanceof Expr\MethodCall ? $Expr->var : $Expr->class;
        }

        return false;
    }

    private function isAccepted(Expr $Expr, Scope $Scope): bool
    {
        return array_any($this->must, fn (Argument $Argument): bool => $Argument->accepts($Expr, $Scope, $this->Places));
    }

    /** @return list<array{Node, Node}> */
    private function replacements(Expr $Expr, Scope $Scope): array
    {
        foreach ($this->must as $Argument) {
            $replacements = $Argument->replacements($Expr);

            if ($replacements !== [] && array_all($replacements, fn (array $pair): bool => $pair[0] !== $Expr || ($pair[1] instanceof Expr && $this->isReplacement($pair[1], $Scope)))) {
                return $replacements;
            }
        }

        return [];
    }

    private function isReplacement(Expr $Expr, Scope $Scope): bool
    {
        return $Expr instanceof Expr\PropertyFetch || $Expr instanceof Expr\MethodCall || $this->isAccepted($Expr, $Scope);
    }
}
