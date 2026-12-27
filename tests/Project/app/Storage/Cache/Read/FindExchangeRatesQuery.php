<?php

namespace Acme\Fixture\Storage\Cache\Read;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Storage\Cache\DataModels\ExchangeRatesModel;
use Illuminate\Support\Facades\Cache;

final readonly class FindExchangeRatesQuery
{
    public function __invoke(string $currency): ExchangeRatesModel
    {
        return ExchangeRatesModel::from((array) Cache::get(CacheKey::exchangeRates->for($currency)));
    }
}
