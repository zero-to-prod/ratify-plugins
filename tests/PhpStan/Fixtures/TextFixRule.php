<?php

namespace Tests\PhpStan\Fixtures;

use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Finds each text, and has a fix for it that makes it the number 3. For the tests of a fix that PHPStan applies. */
final readonly class TextFixRule implements FileCheck
{
    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        return array_map(
            fn (String_ $String): Finding => new Finding($String->getStartLine(), 'A text.', 'text', [[$String, new Int_(3)]]),
            Syntax::find($nodes, String_::class),
        );
    }
}
