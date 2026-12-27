<?php

namespace Acme\Fixture\Values;

use SensitiveParameter;
use SensitiveParameterValue;

/** A secret that is stored, to ask for another with. */
final readonly class RefreshTokenValue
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
