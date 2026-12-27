<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;

/** One thing that breaks a rule. */
final readonly class Finding
{
    /**
     * @param  string|null  $identifier  without the prefix. That of the rule without it, which is the name of its entry
     * @param  list<array{Node, Node}>  $replacements  each node and what replaces it. `phpstan analyse --fix` applies them, and one without any is only reported
     */
    public function __construct(public int $line, public string $message, public ?string $identifier = null, public array $replacements = []) {}
}
