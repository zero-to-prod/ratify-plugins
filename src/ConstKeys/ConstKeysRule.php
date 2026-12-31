<?php

namespace Zerotoprod\RatifyPlugins\ConstKeys;

use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A constant of a class whose text is its own name, such as `const type = 'type'`, is a key. A key is the case of an
 * enum, so that each key is written in one place and read by its case.
 */
final readonly class ConstKeysRule implements FileCheck
{
    public function __construct() {}

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $findings = [];

        foreach (Syntax::find($nodes, Stmt\ClassConst::class) as $ClassConst) {
            foreach ($ClassConst->consts as $Const) {
                if ($Const->value instanceof String_ && $Const->value->value === $Const->name->toString()) {
                    $findings[] = new Finding(
                        $Const->getStartLine(),
                        'Declare the key as a case of an enum, not as a constant. Read it as Enum::case->value.',
                    );
                }
            }
        }

        return $findings;
    }
}
