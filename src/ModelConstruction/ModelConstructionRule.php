<?php

namespace Zerotoprod\RatifyPlugins\ModelConstruction;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * The classes of a layer are built in one way, or by one class.
 *
 * It finds nothing when the layer is empty.
 */
final readonly class ModelConstructionRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  string  $layer  of the classes
     * @param  list<string>  $builders  the static methods that build one
     * @param  string  $argument  `never`, `requestHeaders`, `arrayLiteral` or `any`
     * @param  string  $variable  `any`, `className` or `camelCase`
     */
    public function __construct(
        private Places $Places,
        private string $layer,
        private array $builders,
        private string $argument,
        private string $message,
        private string $variable = 'any',
    ) {}

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $assigned = [];

        foreach (Syntax::find($nodes, Expr\Assign::class) as $Assign) {
            $assigned[spl_object_id($Assign->expr)] = $Assign;
        }

        $broken = [];
        $renames = [];

        foreach ([...Syntax::find($nodes, Expr\StaticCall::class), ...Syntax::find($nodes, Expr\New_::class)] as $Expr) {
            $wanted = $this->variable($Expr);
            $Assign = $assigned[spl_object_id($Expr)] ?? null;
            $isNamed = $wanted === null || ($Assign?->var instanceof Expr\Variable && $Assign->var->name === $wanted);
            $isBuilt = $this->builds($Expr, $Scope);
            $isGiven = $Expr instanceof Expr\StaticCall && $this->takes($Expr, $Scope);

            if ($isBuilt && ! ($isGiven && $isNamed)) {
                $broken[$Expr->getStartLine()] = $isGiven || ($broken[$Expr->getStartLine()] ?? false);
            }

            // Of any class, so that this and another rule do not give one name to two variables.
            if ($wanted !== null && $Assign !== null) {
                $renames[] = [$Assign, $wanted];
            }
        }

        $fixes = array_filter($broken) === [] ? [] : VariableRename::fixes($nodes, $renames);
        $findings = [];

        foreach ($broken as $line => $isGiven) {
            $findings[] = new Finding($line, $this->message, replacements: $isGiven ? $fixes[$line] ?? [] : []);
        }

        return $findings;
    }

    private function builds(Expr\StaticCall|Expr\New_ $Expr, Scope $Scope): bool
    {
        return ($Expr instanceof Expr\New_ || Call::of($Expr, $Scope)?->is(...$this->builders) === true)
            && $this->Places->isIn(Syntax::className($Expr), $this->layer);
    }

    private function takes(Expr\StaticCall $StaticCall, Scope $Scope): bool
    {
        $Given = (Syntax::args($StaticCall)[0] ?? null)?->value;

        if ($this->argument === 'requestHeaders') {
            return ($Given instanceof Expr\MethodCall || $Given instanceof Expr\NullsafeMethodCall)
                && Call::of($Given, $Scope)?->is('header') === true && ! $Given->isFirstClassCallable() && Syntax::args($Given) === [];
        }

        return $this->argument === 'any' || ($this->argument === 'arrayLiteral' && $Given instanceof Expr\Array_);
    }

    /** The name the variable should have, or null when any will do. */
    private function variable(Expr\StaticCall|Expr\New_ $Expr): ?string
    {
        $class = Syntax::basename((string) Syntax::className($Expr));

        return ['className' => $class, 'camelCase' => lcfirst($class)][$this->variable] ?? null;
    }
}
