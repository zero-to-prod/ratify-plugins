<?php

namespace Zerotoprod\RatifyPlugins\Reveal;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use SensitiveParameterValue;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Place;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * A sensitive value is opened only where it leaves the application, or is stored.
 *
 * A value is sensitive when it is in the `values` layer and holds a SensitiveParameterValue. Without that layer the rule is off.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class RevealRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  string  $method  what opens a sensitive value
     * @param  array<string, list<string>>  $allowedIn  where some may be opened, by the class of the value
     */
    public function __construct(
        private Boundaries $Boundaries,
        private Places $Places,
        private string $method,
        private array $allowedIn,
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);

        if (! $Call?->on instanceof Expr || ! $this->Places->has('values')) {
            return [];
        }

        foreach ($Call->classes() as $class) {
            // A method that is not named could be any of them.
            $opens = ($Call->name === null || $Call->is($this->method)) && $this->Boundaries->isSensitive($class)
                || ($Call->name === null || $Call->is('getValue')) && $class === SensitiveParameterValue::class;

            if ($opens && ! $this->Places->isIn(Place::of($Scope), ...$this->allowedIn[$class] ?? [])) {
                return [new Finding($Node->getStartLine(), "$class is revealed here. Pass the value on, and reveal it where it is sent or stored.")];
            }
        }

        return [];
    }
}
