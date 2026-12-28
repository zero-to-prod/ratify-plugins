<?php

namespace Zerotoprod\RatifyPlugins\ReplaceFuncCall;

use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;

/** A call to a function that has a meaning in the project is a call to the static method that says so. */
final readonly class ReplaceFuncCall implements Preset
{
    /** @param  list<Replacement>  $replacements  the first that fits a call is used */
    public function __construct(private array $replacements) {}

    public function define(): array
    {
        return [new RectorRule(ReplaceFuncCallWithStaticCallRector::class, [ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => $this->replacements])];
    }
}
