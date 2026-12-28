<?php

namespace Acme\Fixture\Storage\Cache\Read\Fixtures {

    use Acme\Fixture\Enums\CacheKey;
    use Acme\Fixture\Storage\Cache\DataModels\ExchangeRatesModel;
    use Illuminate\Support\Facades\Cache;

    final readonly class GoodReadQuery
    {
        public function __invoke(string $currency): ExchangeRatesModel
        {
            return ExchangeRatesModel::from((array) Cache::get(CacheKey::exchangeRates->for($currency)));
        }
    }

    final readonly class HasQuery
    {
        public function __invoke(): bool
        {
            return Cache::has(CacheKey::exchangeRates->value);
        }
    }

    final readonly class PullingQuery
    {
        public function __invoke(): ExchangeRatesModel
        {
            return ExchangeRatesModel::from((array) Cache::pull(CacheKey::exchangeRates->value)); // report
        }
    }

    final readonly class StringKeyQuery
    {
        public function __invoke(): bool
        {
            // StoreKeyRule reports the key.
            return Cache::has('exchange_rates'); // report
        }
    }

    final readonly class InterpolatedQuery
    {
        public function __invoke(string $currency): bool
        {
            return Cache::has("rates$currency"); // report
        }
    }

    final readonly class PowerQuery
    {
        public function __invoke(int $a): bool
        {
            return Cache::has(CacheKey::exchangeRates->for((string) ($a ** 2))); // report
        }
    }

    final readonly class SpaceshipQuery
    {
        public function __invoke(int $a): bool
        {
            return Cache::has(CacheKey::exchangeRates->for((string) ($a <=> 2))); // report
        }
    }

    final readonly class AppendingQuery
    {
        public function __invoke(string $currency): bool
        {
            return Cache::has($currency .= CacheKey::exchangeRates->value); // report
        }
    }

    final readonly class InstanceQuery
    {
        public function __invoke(): bool
        {
            return Cache::get(CacheKey::exchangeRates->value) instanceof ExchangeRatesModel; // report
        }
    }

    final readonly class MixedQuery
    {
        public function __invoke(): mixed // report
        {
            return Cache::get(CacheKey::exchangeRates->value);
        }
    }

    final readonly class TwoCallQuery
    {
        public function __invoke(): bool
        {
            return Cache::has(CacheKey::exchangeRates->value) || true; // report
        }
    }
}

namespace Acme\Fixture\Storage\Cache\Write\Fixtures {

    use Acme\Fixture\Enums\CacheKey;
    use Acme\Fixture\Storage\Cache\DataModels\ExchangeRatesModel;
    use Illuminate\Support\Facades\Cache;

    final readonly class GoodWriteQuery
    {
        public function __invoke(string $currency, ExchangeRatesModel $ExchangeRates): bool
        {
            return Cache::put(CacheKey::exchangeRates->for($currency), $ExchangeRates->toArray(), 3600);
        }
    }

    final readonly class VoidQuery
    {
        public function __invoke(): void // report
        {
            Cache::forget(CacheKey::exchangeRates->value);
        }
    }

    final readonly class StoreQuery
    {
        public function __invoke(): bool
        {
            return Cache::store()->forget(CacheKey::exchangeRates->value); // report
        }
    }

    final readonly class ChainQuery
    {
        public function __invoke(): bool
        {
            return Cache::tags(['a'])->flush(); // report
        }
    }
}
