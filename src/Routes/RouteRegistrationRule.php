<?php

namespace Zerotoprod\RatifyPlugins\Routes;

use Illuminate\Support\Facades\Route;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A route is registered with an enum case and an invokable controller, and nothing looser.
 *
 * Without a `controllers` layer, any class will do as the controller.
 */
final readonly class RouteRegistrationRule implements FileCheck
{
    private const array verbs = ['get', 'post', 'put', 'patch', 'delete', 'options', 'query', 'any'];

    private EnumCases $Paths;

    /**
     * @internal
     *
     * @param  array<string, string|null>  $enums  the enums that hold the paths
     * @param  string  $action  `invokable` for `FooController::class` alone, or `any` for a method of it or a closure as well
     * @param  list<string>  $allowedCalls  what may be called on Route besides the verbs, in any form
     */
    public function __construct(
        private Places $Places,
        array $enums,
        private string $action,
        private array $allowedCalls,
    ) {
        $this->Paths = new EnumCases($enums);
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $findings = [];

        foreach (Syntax::find($nodes, Expr\StaticCall::class) as $StaticCall) {
            $Call = Call::of($StaticCall, $Scope);

            if ($Call?->isOn(Route::class) !== true || $Call->is(...$this->allowedCalls)) {
                continue;
            }

            $args = Syntax::args($StaticCall);
            $isRoute = $Call->is(...self::verbs) && count($args) === 2 && $this->Paths->isValue($args[0]->value);

            if (! $isRoute || ! $this->isAction($args[1]->value)) {
                $findings[] = new Finding($StaticCall->getStartLine(), $this->message(), replacements: $isRoute ? $this->replacements($args[1]->value) : []);
            }
        }

        return $findings;
    }

    private function message(): string
    {
        $controllers = $this->Places->describe('controllers');

        return 'Register a route with a verb, the value of a case of '.$this->Paths->describe()
            .($this->action === 'any' ? ' and a controller' : ' and the ::class of an invokable controller')
            .($controllers === '' ? '.' : " in $controllers.");
    }

    private function isAction(Expr $Expr): bool
    {
        if ($this->controller($Expr) !== null) {
            return true;
        }

        return $this->action === 'any' && ($Expr instanceof Expr\Closure || $Expr instanceof Expr\ArrowFunction
            || ($Expr instanceof Expr\Array_ && count($Expr->items) === 2 && $this->controller($Expr->items[0]->value) !== null));
    }

    /** The controller of `FooController::class`. */
    private function controller(Expr $Expr): ?string
    {
        if (! $Expr instanceof Expr\ClassConstFetch || ! $Expr->class instanceof Name || ! $Expr->name instanceof Identifier || $Expr->name->toLowerString() !== 'class') {
            return null;
        }

        $class = $Expr->class->toString();

        return ! $this->Places->has('controllers') || $this->Places->isIn($class, 'controllers') ? $class : null;
    }

    /**
     * Only `[FooController::class, '__invoke']` has one rewrite.
     *
     * @return list<array{Expr, Expr}>
     */
    private function replacements(Expr $Expr): array
    {
        if (! $Expr instanceof Expr\Array_ || count($Expr->items) !== 2 || ! Syntax::isString($Expr->items[1]->value, '__invoke')) {
            return [];
        }

        $controller = $this->controller($Expr->items[0]->value);

        return $controller === null ? [] : [[$Expr, new Expr\ClassConstFetch(new Name\FullyQualified($controller), 'class')]];
    }
}
