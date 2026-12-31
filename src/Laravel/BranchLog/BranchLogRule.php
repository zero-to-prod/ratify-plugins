<?php

namespace Zerotoprod\RatifyPlugins\Laravel\BranchLog;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * Every branch of an if, elseif or else starts with a log, so the trace says which branch ran.
 *
 * @implements NodeCheck<Stmt\If_>
 */
final readonly class BranchLogRule implements NodeCheck
{
    private CallList $CallList;

    /**
     * @internal
     *
     * @param  array<int|string, mixed>  $calls  as CallList takes them
     * @param  list<string>  $mayMatchNothing
     */
    public function __construct(
        ReflectionProvider $ReflectionProvider,
        Places $Places,
        array $calls,
        array $mayMatchNothing = [],
    ) {
        $this->CallList = new CallList($Places, $calls);
        $this->CallList->assertExist($ReflectionProvider, $mayMatchNothing);
    }

    public function getNodeType(): string
    {
        return Stmt\If_::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $findings = [];

        $this->check($Node->stmts, $Node->getStartLine(), $Scope, $findings);

        foreach ($Node->elseifs as $ElseIf) {
            $this->check($ElseIf->stmts, $ElseIf->getStartLine(), $Scope, $findings);
        }

        if ($Node->else !== null) {
            $this->check($Node->else->stmts, $Node->else->getStartLine(), $Scope, $findings);
        }

        return $findings;
    }

    /**
     * @param  array<Stmt>  $stmts
     * @param  list<Finding>  $findings
     */
    private function check(array $stmts, int $line, Scope $Scope, array &$findings): void
    {
        $First = $stmts[0] ?? null;

        if ($First instanceof Stmt\Expression && $this->logs($First->expr, $Scope)) {
            return;
        }

        $findings[] = new Finding(
            $line,
            'Start the branch with a log, so the trace shows which branch ran.',
        );
    }

    private function logs(Expr $Expr, Scope $Scope): bool
    {
        $Call = Call::of($Expr, $Scope);

        if ($Call === null) {
            return false;
        }

        return $this->CallList->match($Call) !== null
            || array_any($Call->receivers(), fn (Call $Receiver): bool => $this->CallList->match($Receiver) !== null);
    }
}
