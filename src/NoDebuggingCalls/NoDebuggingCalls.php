<?php

namespace Zerotoprod\RatifyPlugins\NoDebuggingCalls;

use Rector\Removing\Rector\FuncCall\RemoveFuncCallRector;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\Rector\RectorRule;

/** Nothing is left that was only for debugging. Rector removes what prints, and what ends the process is refused. */
final readonly class NoDebuggingCalls implements Preset
{
    /** What an exemption calls the arch test. */
    public const string calls = 'arch.debuggingCalls';

    public function define(): array
    {
        return [
            new RectorRule(RemoveFuncCallRector::class, ['dd', 'dump', 'ray', 'var_dump']),
            new ForbiddenFunctions(self::calls, ['dd', 'ddd', 'exit']),
        ];
    }
}
