<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use Rector\Contract\Rector\RectorInterface;
use Zerotoprod\Ratify\Contribution;

/** A rule that Rector runs. */
final readonly class RectorRule implements Contribution
{
    /**
     * @param  class-string<RectorInterface>  $class
     * @param  array<array-key, mixed>  $configuration  empty when it takes none
     */
    public function __construct(public string $class, public array $configuration = []) {}

    public function key(): string
    {
        return $this->class;
    }
}
