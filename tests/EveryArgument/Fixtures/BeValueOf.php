<?php

namespace Acme\Fixture\Fixtures\BeValueOf;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function values(CacheKey $key, SessionKey $session, mixed $anything): void
{
    Recorder::take(CacheKey::exchangeRates->value);
    Recorder::take($key->value);
    Recorder::take(SessionKey::pendingOrder->value); // report
    Recorder::take(CacheKey::exchangeRates); // report
    Recorder::take(CacheKey::exchangeRates->name); // report
    Recorder::take('exchange_rates'); // report
    Recorder::take('not_a_value'); // report
    Recorder::take($anything->value); // report
    Recorder::take($key); // report
}

function nullable(?CacheKey $key): void
{
    Recorder::take($key?->value); // report
}
