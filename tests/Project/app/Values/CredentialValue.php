<?php

namespace Acme\Fixture\Values;

use SensitiveParameter;
use SensitiveParameterValue;

/** A value that holds a secret. */
final readonly class CredentialValue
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
}
