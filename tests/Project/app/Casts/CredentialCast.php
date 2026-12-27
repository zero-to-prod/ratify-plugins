<?php

namespace Acme\Fixture\Casts;

use Acme\Fixture\Values\CredentialValue;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** @implements CastsAttributes<CredentialValue, CredentialValue> */
final readonly class CredentialCast implements CastsAttributes
{
    public function get(Model $Model, string $key, mixed $value, array $attributes): ?CredentialValue
    {
        return is_string($value) ? new CredentialValue($value) : null;
    }

    public function set(Model $Model, string $key, mixed $value, array $attributes): ?string
    {
        return $value instanceof CredentialValue ? $value->reveal() : null;
    }
}
