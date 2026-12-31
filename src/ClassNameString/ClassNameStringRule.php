<?php

namespace Zerotoprod\RatifyPlugins\ClassNameString;

use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A string literal that names an existing class, interface, trait or enum is written as Foo::class instead. The class is
 * then renamed with its references, and a misspelt name is a missing class rather than a string that is never checked.
 * A namespace or an unqualified name, which is often a plain word, is not reported.
 */
final readonly class ClassNameStringRule implements FileCheck
{
    /** @internal */
    public function __construct(private ReflectionProvider $ReflectionProvider) {}

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        $findings = [];

        foreach (Syntax::find($nodes, String_::class) as $String_) {
            if (! $this->namesClass($String_->value)) {
                continue;
            }

            $name = ltrim($String_->value, '\\');

            $findings[] = new Finding(
                $String_->getStartLine(),
                "Write '$name' as $name::class, not as a string, so that a rename of the class reaches it.",
            );
        }

        return $findings;
    }

    /** Whether the text is the name of a class that exists, which a namespace or a glob is not. */
    private function namesClass(string $text): bool
    {
        $name = ltrim($text, '\\');

        if (preg_match('/^[A-Za-z_]\w*(?:\\\\[A-Za-z_]\w*)+$/', $name) !== 1) {
            return false;
        }

        return $this->ReflectionProvider->hasClass($name);
    }
}
