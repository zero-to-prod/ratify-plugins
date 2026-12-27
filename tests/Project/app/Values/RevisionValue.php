<?php

namespace Acme\Fixture\Values;

/** A value that holds no secret, and counts. */
final readonly class RevisionValue
{
    public function __construct(public int $value) {}

    public static function first(): self
    {
        return new self(1);
    }

    public function next(): self
    {
        return new self($this->value + 1);
    }

    public function isAfter(self $self): bool
    {
        return $this->value > $self->value;
    }
}
