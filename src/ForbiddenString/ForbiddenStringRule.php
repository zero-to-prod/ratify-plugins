<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenString;

use InvalidArgumentException;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** String literals that are one of the given strings are reported. */
final readonly class ForbiddenStringRule implements FileCheck
{
    /** @var array<string, true> */
    private array $strings;

    /**
     * @internal
     *
     * @param  list<string>  $strings  the texts that are not written
     *
     * @throws InvalidArgumentException when there is no string, which would report nothing
     */
    public function __construct(array $strings, private string $instead)
    {
        $strings !== [] || throw new InvalidArgumentException('ForbiddenString has no string, so nothing would be reported.');
        $this->strings = array_fill_keys($strings, true);
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $findings = [];

        foreach (Syntax::find($nodes, String_::class) as $String) {
            if (! isset($this->strings[$String->value])) {
                continue;
            }

            $findings[] = new Finding($String->getStartLine(), "'$String->value' is not written here. $this->instead");
        }

        return $findings;
    }
}
