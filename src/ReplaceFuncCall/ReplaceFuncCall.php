<?php

namespace Zerotoprod\RatifyPlugins\ReplaceFuncCall;

use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;

/** A call to a function that has a meaning in the project is a call to the static method that says so. */
final readonly class ReplaceFuncCall implements Plugin
{
    /** @param  list<array{function: string, class: class-string, method: string, where?: array<string, scalar|null>, pass?: list<string>}>  $replacements  the first that fits a call is used. The rule says what each option does, and refuses any other */
    public function __construct(private array $replacements) {}

    public function plugins(): array
    {
        return [new RectorRule(ReplaceFuncCallWithStaticCallRector::class, [ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => $this->replacements])];
    }
}
