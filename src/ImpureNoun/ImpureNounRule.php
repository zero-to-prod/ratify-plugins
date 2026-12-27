<?php

namespace Zerotoprod\RatifyPlugins\ImpureNoun;

use DateTimeInterface;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Constant\ConstantStringType;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Place;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * A DataModel, and a class in one of the `pureLayers`, such as values, rules and mappers, is pure:
 * the same input gives the same result, and nothing else changes.
 *
 * It names what a noun may call, so that anything new is reported until it is listed. Calls on
 * adapters are left to another rule, as nothing but an action may make them.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class ImpureNounRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $pureLayers  layers held as pure as a DataModel
     * @param  list<string>  $pureClasses  classes outside them that are as pure, or do nothing until something else uses them
     * @param  list<string>  $impureMethods  methods that are not pure, on any class
     * @param  list<string>  $impureFunctions  functions of PHP itself that reach outside. Any other function of PHP's is pure
     * @param  list<string>  $pureHelpers  functions of packages and the project that are pure. Any other one is not, such as app()
     */
    public function __construct(
        private ReflectionProvider $ReflectionProvider,
        private Boundaries $Boundaries,
        private Places $Places,
        private array $pureLayers,
        private array $pureClasses,
        private array $impureMethods,
        private array $impureFunctions,
        private array $pureHelpers,
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        // A DataModel trait's own dd() and dump() are not the noun's doing.
        if (! $this->isHeldPure($Scope->getClassReflection(), Place::of($Scope)) || array_any(Place::of($Scope), $this->Boundaries->makesNouns(...))) {
            return [];
        }

        $impurity = $this->impurity($Node, $Scope);

        return $impurity === null ? [] : [new Finding($Node->getStartLine(), "$impurity is not pure, and this class does no I/O.")];
    }

    /** @param  list<string>|string  $names  of its place */
    private function isHeldPure(?ClassReflection $ClassReflection, array|string $names): bool
    {
        return $this->Boundaries->isNoun($ClassReflection) || $this->Places->isIn($names, ...$this->pureLayers);
    }

    private function impurity(Expr $Expr, Scope $Scope): ?string
    {
        $Call = Call::visited($Expr, $Scope);

        if ($Call?->Node instanceof FuncCall && $Call->on === null) {
            return $this->functionImpurity($Call->Node, $Scope);
        }

        foreach ($Call?->classes() ?? [] as $class) {
            $isNew = $Call->Node instanceof New_;

            if ($this->readsClock($Call, $class, $Scope)
                || (($isNew || ! $this->Boundaries->isAdapter($class)) && (! $this->allows($class) || $Call->is(...$this->impureMethods)))) {
                return $isNew ? "new $class" : "$class::".($Call->name ?? '{dynamic}').'()';
            }
        }

        return null;
    }

    /** Whether it makes a date of the time now, for lack of a text or of a year in it. */
    private function readsClock(Call $Call, string $class, Scope $Scope): bool
    {
        if (! $Call->is('__construct', 'parse') || ! $this->Boundaries->isA($class, DateTimeInterface::class) || $Call->Node->isFirstClassCallable()) {
            return false;
        }

        $Text = $Call->argument(0, 'datetime', 'time');

        return $Text === null || array_any($Scope->getType($Text)->getConstantStrings(), fn (ConstantStringType $Type): bool => date_parse($Type->getValue())['year'] === false);
    }

    private function functionImpurity(FuncCall $FuncCall, Scope $Scope): ?string
    {
        if (! $FuncCall->name instanceof Name || ! $this->ReflectionProvider->hasFunction($FuncCall->name, $Scope)) {
            return null;
        }

        $Function = $this->ReflectionProvider->getFunction($FuncCall->name, $Scope);
        $function = strtolower($Function->getName());
        $isPure = $Function->isBuiltin() ? ! in_array($function, $this->impureFunctions, true) : in_array($function, $this->pureHelpers, true);

        return $isPure ? null : "$function()";
    }

    private function allows(string $class): bool
    {
        if (! $this->ReflectionProvider->hasClass($class)) {
            return false;
        }

        $ClassReflection = $this->ReflectionProvider->getClass($class);

        return $ClassReflection->isEnum()
            || $this->isHeldPure($ClassReflection, $class)
            || $this->Boundaries->isAny($class, $this->pureClasses);
    }
}
