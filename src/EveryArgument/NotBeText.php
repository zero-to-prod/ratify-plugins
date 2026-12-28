<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Anything but a text that is written there, alone or as part of a longer one. A variable passes. */
final readonly class NotBeText implements Checked
{
    /**
     * @param  array<class-string<BackedEnum>, string|null>  $enums  those that hold the texts, each with the method that gives one, or null for the value of the case. A text of one case is rewritten
     * @param  string|null  $matching  a regular expression for the texts it is about. All of them without it
     *
     * @throws InvalidArgumentException when `matching` is not a regular expression
     */
    public function __construct(private array $enums = [], private ?string $matching = null)
    {
        $matching === null || Syntax::assertPattern($matching, '`matching`');
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        new EnumCases($this->enums);
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        return ! array_any($this->texts($Expr), fn (string $text): bool => $this->matching === null || preg_match($this->matching, $text) === 1);
    }

    public function replacements(Expr $Expr): array
    {
        $Case = $Expr instanceof String_ ? new EnumCases($this->enums)->expressionOf($Expr->value) : null;

        return $Case === null ? [] : [[$Expr, $Case]];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['notBeText' => ['enums' => $this->enums, 'matching' => $this->matching]];
    }

    /** @return list<string> the texts written out in it */
    private function texts(Node $Node): array
    {
        if ($Node instanceof Expr\BinaryOp\Concat) {
            return [...$this->texts($Node->left), ...$this->texts($Node->right)];
        }

        if ($Node instanceof InterpolatedString) {
            return array_merge([], ...array_map($this->texts(...), array_values($Node->parts)));
        }

        return $Node instanceof String_ || $Node instanceof InterpolatedStringPart ? [$Node->value] : [];
    }
}
