<?php

namespace Zerotoprod\RatifyPlugins\Storage;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A store is keyed by the cases of its enum. An array of keys, or keyed by them, will do as well.
 *
 * @implements NodeCheck<Expr\CallLike>
 */
final readonly class StoreKeyRule implements NodeCheck
{
    /** @internal */
    public function __construct(private StoreCalls $StoreCalls, private string $store) {}

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $Store = $this->StoreCalls->stores[$this->store];
        $Call = Call::visited($Node, $Scope);

        if ($Call === null || $this->isKeyed($Store, $Call)) {
            return [];
        }

        $String = $this->literal($Store, $Call);
        $Case = $String === null ? null : $Store->Keys?->expressionOf($String->value);

        return [new Finding($Node->getStartLine(), "Key the $Store->name with a case of {$Store->Keys?->describe()}.", replacements: $String === null || $Case === null ? [] : [[$String, $Case]])];
    }

    /** Whether the call has the keys it needs, or needs none. */
    private function isKeyed(Store $Store, Call $Call): bool
    {
        if (! $this->StoreCalls->isOn($Store, $Call)) {
            return true;
        }

        $key = $this->key($Call);

        if ($key === null) {
            return $Call->on === null || Call::names($Store->keylessMethods, (string) $Call->name);
        }

        return Call::names($Store->keylessMethods, (string) $Call->name) || ($this->takesKey($Store, $Call) && $this->isKey($Store, $key));
    }

    private function key(Call $Call): ?Expr
    {
        return $Call->argument(0, 'key', 'keys', 'values');
    }

    private function takesKey(Store $Store, Call $Call): bool
    {
        return $Call->on === null || Call::names($Store->keyedMethods, (string) $Call->name);
    }

    private function isKey(Store $Store, Expr $Expr): bool
    {
        return $Expr instanceof Expr\Array_
            ? array_all($Expr->items, fn (Node\ArrayItem $ArrayItem): bool => ! $ArrayItem->unpack && $Store->Keys?->isText($ArrayItem->key ?? $ArrayItem->value))
            : $Store->Keys?->isText($Expr) === true;
    }

    /** The key, or the text it begins with, when it is written out and is all that is wrong. */
    private function literal(Store $Store, Call $Call): ?String_
    {
        $key = Syntax::leftmost($this->key($Call));

        return $key instanceof String_ && $this->takesKey($Store, $Call) ? $key : null;
    }
}
