<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A case of an enum: `Enum::case->value`, what a method of a case returns, or a text joined with `.` that begins with either. A variable
 * does not pass. Of an array that is written there, each key is one, or each value that has no key.
 */
final readonly class BeCaseOf implements Checked
{
    /**
     * @param  list<class-string<BackedEnum>>  $enums  those that hold the texts
     * @param  bool  $whole  whether it has to be `Enum::case->value`, and no more than that
     *
     * @throws InvalidArgumentException when there is none
     */
    public function __construct(private array $enums, private bool $whole = false)
    {
        $enums !== [] || throw new InvalidArgumentException('BeCaseOf has no enum, so nothing would pass.');
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        $this->Cases();
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        $Cases = $this->Cases();

        if ($Expr instanceof Expr\Array_) {
            return array_all($Expr->items, fn (Node\ArrayItem $ArrayItem): bool => ! $ArrayItem->unpack && $this->isCase($Cases, $ArrayItem->key ?? $ArrayItem->value));
        }

        return $this->isCase($Cases, $Expr);
    }

    public function replacements(Expr $Expr): array
    {
        $First = Syntax::leftmost($Expr);
        $Case = $First instanceof String_ ? $this->Cases()->expressionOf($First->value) : null;

        return $Case === null ? [] : [[$First, $Case]];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beCaseOf' => ['enums' => $this->enums, 'whole' => $this->whole]];
    }

    private function isCase(EnumCases $Cases, Expr $Expr): bool
    {
        return $this->whole ? $Cases->isValue($Expr) : $Cases->isText($Expr);
    }

    private function Cases(): EnumCases
    {
        return new EnumCases(array_fill_keys($this->enums, null));
    }
}
