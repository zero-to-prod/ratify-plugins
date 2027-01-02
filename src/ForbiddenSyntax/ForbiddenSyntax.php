<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenSyntax;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Scalar\InterpolatedString;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These nodes are not written here. Register one for each reason. */
final readonly class ForbiddenSyntax implements Preset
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
     * @param  list<class-string<Node>>  $nodes  what the code is parsed into, such as Match_
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenSyntaxRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  Selector|null  $declaring  the classes it is about, by the namespaces that declare one
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when it forbids no node
     */
    public function __construct(
        private array $nodes,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?Selector $declaring = null,
        private ?string $identifier = null,
    ) {
        $nodes !== [] || throw new InvalidArgumentException("$name forbids nothing.");
    }

    public function define(): array
    {
        $options = ['nodes' => $this->nodes, 'instead' => $this->instead];
        $this->declaring === null || $options['declaring'] = $this->declaring;

        return [new PhpStanRule(
            ForbiddenSyntaxRule::class,
            $options,
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
        )];
    }
}
