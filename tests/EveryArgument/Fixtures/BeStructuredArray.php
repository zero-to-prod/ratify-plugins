<?php

namespace Acme\Fixture\Fixtures\BeStructuredArray;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function contexts(array $packed, mixed $value, string $key): void
{
    Recorder::take([CacheKey::exchangeRates->value => SessionKey::pendingOrder->value]);
    Recorder::take([CacheKey::exchangeRates->value => $value]);
    Recorder::take([CacheKey::exchangeRates->value => $value::CONST]);
    Recorder::take([CacheKey::exchangeRates->value => [
        CacheKey::exchangeRates->value => SessionKey::pendingOrder->value,
    ]]);
    Recorder::take([SessionKey::pendingOrder->value]);
    Recorder::take([SessionKey::pendingOrder->value => SessionKey::pendingOrder->value]); // report
    Recorder::take([CacheKey::exchangeRates->value => CacheKey::exchangeRates->value]); // report
    Recorder::take([CacheKey::exchangeRates->value => 'literal']); // report
    Recorder::take([CacheKey::exchangeRates->value => SessionKey::pendingOrder]); // report
    Recorder::take([CacheKey::exchangeRates->value, ...$packed]); // report
    Recorder::take([...$packed]); // report
    Recorder::take([$key => SessionKey::pendingOrder->value]); // report
    Recorder::take([]); // report
    Recorder::take(['key' => SessionKey::pendingOrder->value]); // report
    Recorder::take($value); // report
}
