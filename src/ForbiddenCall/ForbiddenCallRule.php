<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCall;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Functions and methods that the project does not call.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class ForbiddenCallRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  array<int|string, string|list<string>>  $calls  as Call::isOneOf() takes them
     * @param  int  $minArguments  a call with fewer is allowed
     */
    public function __construct(private array $calls, private string $message, private int $minArguments = 0) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);

        // How many arguments `foo(...)` will be given is not known.
        return $Call !== null
            && ($Call->Node->isFirstClassCallable() || count(Syntax::args($Call->Node)) >= $this->minArguments)
            && $Call->isOneOf($this->calls) ? [new Finding($Node->getStartLine(), $this->message)] : [];
    }
}
