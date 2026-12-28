<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCode;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Scalar\InterpolatedString;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These names, nodes or comments are not written here. Register one for each reason. */
final readonly class ForbiddenCode implements Preset
{
    /** The nodes of code that decides, calculates or defers. */
    public const array logic = [
        Expr\Ternary::class, Expr\Match_::class, Expr\Throw_::class, Expr\NullsafeMethodCall::class, Expr\NullsafePropertyFetch::class,
        BinaryOp\Coalesce::class, BinaryOp\BooleanAnd::class, BinaryOp\BooleanOr::class,
        BinaryOp\LogicalAnd::class, BinaryOp\LogicalOr::class, BinaryOp\LogicalXor::class,
        BinaryOp\Plus::class, BinaryOp\Minus::class, BinaryOp\Mul::class, BinaryOp\Div::class, BinaryOp\Mod::class,
        BinaryOp\Concat::class, BinaryOp\Pow::class, BinaryOp\Spaceship::class,
        Expr\Instanceof_::class, InterpolatedString::class, Expr\Closure::class, Expr\ArrowFunction::class,
        Expr\Assign::class, Expr\AssignOp::class, Expr\FuncCall::class,
    ];

    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenCodeRule:name`, and its identifier unless it has another
     * @param  string  $message  what to do instead
     * @param  list<string>  $classes  classes and namespaces, in an import or in code. Laravel has a global name for each facade as well, such as `DB`
     * @param  list<class-string<Node>>  $nodes  what the code is parsed into, such as Match_
     * @param  string|null  $comments  a regular expression for what a comment holds
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  Selector|null  $of  the classes it is about
     *
     * @throws InvalidArgumentException when it forbids nothing
     */
    public function __construct(
        private string $name,
        private string $message,
        private array $classes = [],
        private array $nodes = [],
        private ?string $comments = null,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
        private array $mayMatchNothing = [],
        private ?Selector $of = null,
    ) {
        [...$classes, ...$nodes] !== [] || $comments !== null || throw new InvalidArgumentException("$name forbids nothing.");
    }

    public function define(): array
    {
        return [new PhpStanRule(ForbiddenCodeRule::class, ['message' => $this->message, ...array_filter([
            'classes' => $this->classes, 'nodes' => $this->nodes, 'comments' => $this->comments, 'of' => $this->of,
        ])], $this->name, $this->in, $this->except, $this->identifier, mayMatchNothing: $this->mayMatchNothing)];
    }
}
