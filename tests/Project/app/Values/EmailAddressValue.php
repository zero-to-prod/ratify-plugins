<?php

namespace Acme\Fixture\Values;

use SensitiveParameter;
use SensitiveParameterValue;

/** A value that is sensitive, and which more folders may open than a secret. */
final readonly class EmailAddressValue
{
    private SensitiveParameterValue $value;

    public function __construct(#[SensitiveParameter] string $value)
    {
        $this->value = new SensitiveParameterValue($value);
    }

    public function reveal(): string
    {
        /** @var string */
        return $this->value->getValue();
    }

    public function equals(self $self): bool
    {
        return $this->reveal() === $self->reveal();
    }
}
