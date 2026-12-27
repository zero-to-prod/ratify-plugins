<?php

namespace Zerotoprod\RatifyPlugins\Responses;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Support\Facades\Response as ResponseFacade;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use Symfony\Component\HttpFoundation\Response;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * What answers a request does so with a model, so that each body has a declared shape.
 *
 * @implements NodeCheck<Node>
 */
final readonly class ResponseBodyRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $checks  `arrayReturn`, `untypedBody` and `looseHeaders`
     */
    public function __construct(
        private Boundaries $Boundaries,
        private array $checks,
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Call = Call::visited($Node, $Scope);

        if (! $Node instanceof Return_ && $Call === null) {
            return [];
        }

        $broken = $Node instanceof Return_
            ? ['arrayReturn' => $this->returnsArray($Node, $Scope)]
            : ['untypedBody' => $this->hasUntypedBody($Call), 'looseHeaders' => $this->hasLooseHeaders($Call, $Scope)];

        $messages = [
            'arrayReturn' => 'An array answers the request here. Respond with a model.',
            'untypedBody' => 'The body of this response has no declared shape. Respond with a model.',
            'looseHeaders' => 'The headers of this response are written out here. Take them from the model.',
        ];

        return array_map(
            fn (string $check): Finding => new Finding($Node->getStartLine(), $messages[$check]),
            array_values(array_intersect(array_keys(array_filter($broken)), $this->checks)),
        );
    }

    /** A method that is not public answers nothing itself, and neither does a closure within one. */
    private function returnsArray(Return_ $Return_, Scope $Scope): bool
    {
        $Function = $Scope->getFunction();

        return $Return_->expr instanceof Expr\Array_
            && ! ($Function instanceof MethodReflection && (! $Function->isPublic() || $Scope->isInAnonymousFunction()));
    }

    /** The body of json() is for TypedArgument, but one that has none, or `json(...)`, is not seen there. */
    private function hasUntypedBody(Call $Call): bool
    {
        return ($Call->isOneOf(['response']) && $Call->argument(0, 'content') instanceof Expr\Array_)
            || ($Call->argument(0, 'data') === null && $Call->isOneOf([ResponseFacade::class => ['json'], ResponseFactory::class => ['json']]));
    }

    private function hasLooseHeaders(Call $Call, Scope $Scope): bool
    {
        // Headers added one by one.
        if ($Call->on instanceof Expr && $Call->is('header', 'withHeaders') && $this->beginsWithResponse($Call->on)) {
            return true;
        }

        $args = array_values(Syntax::args($Call->Node));

        // Headers follow the status, or are named.
        return array_any($args, fn (Node\Arg $Arg, int $position): bool => $Arg->value instanceof Expr\Array_
            && ($Arg->name?->toString() === 'headers' || ($Arg->name === null && $position > 0 && $Scope->getType($args[$position - 1]->value)->isInteger()->yes())))
            && array_any($Scope->getType($Call->Node)->getObjectClassNames(), fn (string $type): bool => $this->Boundaries->isA($type, Response::class));
    }

    private function beginsWithResponse(Expr $Expr): bool
    {
        while ($Expr instanceof Expr\MethodCall) {
            $Expr = $Expr->var;
        }

        return $Expr instanceof Expr\FuncCall && Syntax::called($Expr) === 'response';
    }
}
