<?php

namespace Acme\Fixture\Fixtures\BeStructuredArrayValues;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\LogValue;
use Acme\Fixture\Enums\SessionKey;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function contexts(array $packed, mixed $value, string $key): void
{
    Recorder::take([CacheKey::exchangeRates->value => SessionKey::pendingOrder->value]);
    Recorder::take([CacheKey::exchangeRates->value => LogValue::request->value]);
    Recorder::take([CacheKey::exchangeRates->value => $value]);
    Recorder::take([CacheKey::exchangeRates->value => [
        CacheKey::exchangeRates->value => LogValue::request->value,
    ]]);
    Recorder::take([SessionKey::pendingOrder->value => SessionKey::pendingOrder->value]); // report
    Recorder::take([CacheKey::exchangeRates->value => CacheKey::exchangeRates->value]); // report
    Recorder::take([CacheKey::exchangeRates->value => 'literal']); // report
    Recorder::take([CacheKey::exchangeRates->value, ...$packed]); // report
    Recorder::take([$key => LogValue::request->value]); // report
    Recorder::take([]); // report
}
