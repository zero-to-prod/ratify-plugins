<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCall;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Matched;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Functions and methods that the project does not call. In a chain, the first that is reported stands for those made on its result.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class ForbiddenCallRule implements NodeCheck
{
    private CallList $CallList;

    /**
     * @internal
     *
     * @param  array<int|string, mixed>  $calls  as CallList takes them
     * @param  int  $minArguments  a call with fewer is allowed
     * @param  list<string>  $mayMatchNothing
     */
    public function __construct(
        ReflectionProvider $ReflectionProvider,
        Places $Places,
        array $calls,
        private string $message,
        private int $minArguments = 0,
        array $mayMatchNothing = [],
    ) {
        $this->CallList = new CallList($Places, $calls);
        $this->CallList->assertExist($ReflectionProvider, $mayMatchNothing);
    }

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);
        $Matched = $Call === null ? null : $this->reported($Call);

        if ($Call === null || $Matched === null || array_any($Call->receivers(), fn (Call $Receiver): bool => $this->reported($Receiver) !== null)) {
            return [];
        }

        return [new Finding($Node->getStartLine(), "$Matched->called is not called here. $this->message")];
    }

    private function reported(Call $Call): ?Matched
    {
        // How many arguments `foo(...)` will be given is not known.
        return $Call->Node->isFirstClassCallable() || count(Syntax::args($Call->Node)) >= $this->minArguments ? $this->CallList->match($Call) : null;
    }
}
