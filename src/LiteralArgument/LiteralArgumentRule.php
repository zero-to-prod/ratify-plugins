<?php

namespace Zerotoprod\RatifyPlugins\LiteralArgument;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * What some calls are given is a case of an enum, and never a text that is written there, alone or as part of a longer one.
 *
 * @implements NodeCheck<Expr\CallLike>
 */
final readonly class LiteralArgumentRule implements NodeCheck
{
    private EnumCases $Cases;

    /**
     * @internal
     *
     * @param  array<string, string|null>  $enums
     * @param  array<string, int|'values'|null|array<string, int|'values'|null>>  $calls  as Call::given() takes them
     * @param  list<string>  $parameters
     * @param  string|null  $text  a regular expression
     *
     * @throws InvalidArgumentException when an enum cannot be used, or `text` is not a regular expression
     */
    public function __construct(
        private string $message,
        array $enums,
        private array $calls,
        private array $parameters = [],
        private ?string $text = null,
    ) {
        $this->Cases = new EnumCases($enums);
        $text === null || Syntax::assertPattern($text, '`text`');
    }

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $given = Call::visited($Node, $Scope)?->given($this->calls, $this->parameters) ?? [];
        $Literal = array_find($given, fn (Expr $Expr): bool => array_any(
            $this->texts($Expr),
            fn (string $text): bool => $this->text === null || preg_match($this->text, $text) === 1,
        ));

        if ($Literal === null) {
            return [];
        }

        $Case = $Literal instanceof String_ ? $this->Cases->expressionOf($Literal->value) : null;

        return [new Finding($Node->getStartLine(), "$this->message a case of {$this->Cases->describe()}.", replacements: $Case === null ? [] : [[$Literal, $Case]])];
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
