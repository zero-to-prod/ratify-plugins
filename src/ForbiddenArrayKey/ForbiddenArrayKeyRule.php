<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenArrayKey;

use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * String literals are not written as array keys here: keys are expressions, such as `Enum::case->value`, in array access,
 * in arrays given to builders, and in returned arrays.
 */
final readonly class ForbiddenArrayKeyRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  array<string, int>  $builders  call name => position of the array argument
     */
    public function __construct(
        private array $builders,
        private bool $returns,
        private bool $access,
        private ?string $instead = null,
    ) {}

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $findings = [];

        if ($this->access) {
            foreach (Syntax::find($nodes, Expr\ArrayDimFetch::class) as $ArrayDimFetch) {
                if ($ArrayDimFetch->dim instanceof String_) {
                    $findings[] = $this->finding($ArrayDimFetch->getStartLine());
                }
            }
        }

        if ($this->builders !== []) {
            foreach (Syntax::find($nodes, Expr\CallLike::class) as $Node) {
                $Call = Call::of($Node, $Scope);

                if ($Call === null || $Call->name === null) {
                    continue;
                }

                $builder = array_find(array_keys($this->builders), fn (string $builder): bool => $Call->is($builder));
                $Array = $builder === null ? null : $Call->argument($this->builders[$builder]);

                if ($Array instanceof Expr\Array_) {
                    array_push($findings, ...$this->literalKeys($Array));
                }
            }
        }

        if ($this->returns) {
            foreach (Syntax::find($nodes, Stmt\Return_::class) as $Return) {
                if ($Return->expr instanceof Expr\Array_) {
                    array_push($findings, ...$this->literalKeys($Return->expr));
                }
            }
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function literalKeys(Expr\Array_ $Array_): array
    {
        $findings = [];

        foreach ($Array_->items as $ArrayItem) {
            if ($ArrayItem->key instanceof String_) {
                $findings[] = $this->finding($ArrayItem->key->getStartLine());
            }
        }

        return $findings;
    }

    private function finding(int $line): Finding
    {
        return new Finding(
            $line,
            'Write the key as an expression, such as Enum::case->value, not as a string.'
                .($this->instead === null ? '' : " $this->instead"),
        );
    }
}
