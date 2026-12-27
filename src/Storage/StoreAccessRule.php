<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * Only the queries of a store reach it, whether through its facade, its function, the request or an
 * injected class, or by something that writes to it for them.
 *
 * Off without a `<store>Read` or `<store>Write` layer.
 *
 * @implements NodeCheck<Expr>
 */
final readonly class StoreAccessRule implements NodeCheck
{
    /** @internal */
    public function __construct(
        private Places $Places,
        private StoreCalls $StoreCalls,
        private string $store,
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Store = $this->StoreCalls->stores[$this->store];
        $place = $this->Places->describe(...$Store->layers());

        // There would be nowhere to move it.
        if ($place === '') {
            return [];
        }

        // PHPStan gives `?->` a second time, as a `->`.
        if (! $Node instanceof Expr\NullsafeMethodCall && $this->StoreCalls->reaches($Store, $Node, $Scope)) {
            return [new Finding($Node->getStartLine(), "The $Store->name is reached only by a query in $place.")];
        }

        return Call::visited($Node, $Scope)?->isOneOf($Store->writers) === true
            ? [new Finding($Node->getStartLine(), "This writes to the $Store->name, which only a query in $place does.")]
            : [];
    }
}
