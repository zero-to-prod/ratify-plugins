<?php

namespace Acme\Fixture\Values;

/** A value that is read from a text, and written as one. */
final readonly class MessageIdValue
{
    public function __construct(public string $id) {}

    public static function parse(string $url): ?self
    {
        return preg_match('#^mail://(.+)$#', $url, $parts) === 1 ? new self($parts[1]) : null;
    }

    public function __toString(): string
    {
        return "mail://$this->id";
    }
}
