<?php

namespace Zerotoprod\RatifyPlugins\Pure;

use DateTimeInterface;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Constant\ConstantStringType;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;

/**
 * The classes that are held pure do no I/O, and do not read the clock, the configuration or the container.
 *
 * It names what they may use, so that anything new is reported until it is listed.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class PureRule implements NodeCheck
{
    private CallList $mustNotUse;

    /**
     * @internal
     *
     * @param  list<string>  $mayUse  classes, places and functions
     * @param  array<int|string, mixed>  $mustNotUse  as CallList takes them
     * @param  list<string>  $mayMatchNothing
     */
    public function __construct(
        private ReflectionProvider $ReflectionProvider,
        private Reflection $Reflection,
        private Places $Places,
        private ClassMatcher $of,
        private array $mayUse,
        array $mustNotUse,
        array $mayMatchNothing = [],
    ) {
        $this->mustNotUse = new CallList($Places, $mustNotUse);
        $this->mustNotUse->assertExist($ReflectionProvider, $mayMatchNothing);
    }

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if (! $this->of->holds($Scope)) {
            return [];
        }

        $impurity = $this->impurity($Node, $Scope);

        return $impurity === null ? [] : [new Finding($Node->getStartLine(), "$impurity is not pure, and this class does no I/O.")];
    }

    private function impurity(Expr $Expr, Scope $Scope): ?string
    {
        $Call = Call::visited($Expr, $Scope);

        if ($Call?->Node instanceof FuncCall && $Call->on === null) {
            return $this->functionImpurity($Call, $Call->Node, $Scope);
        }

        foreach ($Call?->classes() ?? [] as $class) {
            $isNew = $Call->Node instanceof New_;

            if ($this->readsClock($Call, $class, $Scope) || ! $this->allows($class) || $this->mustNotUse->match($Call) !== null) {
                return $isNew ? "new $class" : "$class::".($Call->name ?? CallList::dynamic).'()';
            }
        }

        return null;
    }

    /** Whether it makes a date of the time now, for lack of a text or of a year in it. */
    private function readsClock(Call $Call, string $class, Scope $Scope): bool
    {
        if (! $Call->is('__construct', 'parse') || ! $this->Reflection->isA($class, DateTimeInterface::class) || $Call->Node->isFirstClassCallable()) {
            return false;
        }

        $Text = $Call->argument(0, 'datetime', 'time');

        return $Text === null || array_any($Scope->getType($Text)->getConstantStrings(), fn (ConstantStringType $Type): bool => date_parse($Type->getValue())['year'] === false);
    }

    private function functionImpurity(Call $Call, FuncCall $FuncCall, Scope $Scope): ?string
    {
        if (! $FuncCall->name instanceof Name || ! $this->ReflectionProvider->hasFunction($FuncCall->name, $Scope)) {
            return null;
        }

        $Function = $this->ReflectionProvider->getFunction($FuncCall->name, $Scope);
        $function = strtolower($Function->getName());
        // One of PHP's is pure unless it is listed, and any other only when it is.
        $isPure = $this->mustNotUse->match($Call) === null && ($Function->isBuiltin() || in_array($function, array_map(strtolower(...), $this->mayUse), true));

        return $isPure ? null : "$function()";
    }

    private function allows(string $class): bool
    {
        if (! $this->ReflectionProvider->hasClass($class)) {
            return false;
        }

        return $this->ReflectionProvider->getClass($class)->isEnum()
            || $this->of->matches($class)
            || array_any($this->mayUse, fn (string $pure): bool => $this->ReflectionProvider->hasClass($pure)
                ? $this->Reflection->isA($class, $pure)
                : str_contains($pure, '\\') && $this->Places->isIn($class, $pure));
    }
}
