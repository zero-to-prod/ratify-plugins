<?php

namespace Acme\Fixture\Storage\Cache\Write;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Storage\Cache\DataModels\ExchangeRatesModel;
use Illuminate\Support\Facades\Cache;

final readonly class KeepExchangeRatesQuery
{
    public function __invoke(string $currency, ExchangeRatesModel $ExchangeRates): bool
    {
        return Cache::put(CacheKey::exchangeRates->for($currency), $ExchangeRates->toArray(), 3600);
    }
}
