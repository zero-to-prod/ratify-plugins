<?php

namespace Acme\Fixture\Fixtures\BeStructuredArrayRequired;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function requiredKeys(): void
{
    Recorder::take([SessionKey::pendingOrder->value => CacheKey::exchangeRates->value, SessionKey::errors->value => CacheKey::exchangeRates->value]);
    Recorder::take([SessionKey::errors->value => CacheKey::exchangeRates->value, SessionKey::pendingOrder->value => CacheKey::exchangeRates->value]);
    Recorder::take([SessionKey::pendingOrder->value => CacheKey::exchangeRates->value, SessionKey::errors->value => [SessionKey::pendingOrder->value => CacheKey::exchangeRates->value]]);
    Recorder::take([SessionKey::pendingOrder->value => CacheKey::exchangeRates->value]); // report
    Recorder::take([SessionKey::errors->value => CacheKey::exchangeRates->value]); // report
    Recorder::take([SessionKey::pendingOrder->value => [SessionKey::errors->value => CacheKey::exchangeRates->value]]); // report
}
