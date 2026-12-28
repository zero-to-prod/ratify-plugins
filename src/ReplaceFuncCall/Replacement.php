<?php

namespace Zerotoprod\RatifyPlugins\ReplaceFuncCall;

use JsonSerializable;

/** A function, and the static method that a call to it becomes. */
final readonly class Replacement implements JsonSerializable
{
    /**
     * @param  class-string  $class
     * @param  array<string, scalar|null>  $where  the literal that each of these parameters must be given, by name. Without it, every call is replaced
     * @param  list<string>|null  $pass  the parameters whose arguments are passed on, in order. Without it, all that are not in `where`
     */
    public function __construct(public string $function, public string $class, public string $method, public array $where = [], public ?array $pass = null) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}
