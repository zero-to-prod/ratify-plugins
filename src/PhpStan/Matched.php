<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

/** A call that a list has. */
final readonly class Matched
{
    /**
     * @param  string  $called  what was called, for a message, such as `Acme\Mail::send()`
     * @param  int|'values'|array{int, 'values'}|null  $position  of the argument that the list says
     */
    public function __construct(public string $called, public int|string|array|null $position = null) {}
}
