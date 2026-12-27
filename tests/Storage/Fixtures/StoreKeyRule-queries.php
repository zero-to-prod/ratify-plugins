<?php

namespace Acme\Fixture\Storage\Cache\Read\KeyFixtures {

    use Acme\Fixture\Enums\CacheKey;
    use Illuminate\Support\Facades\Cache;

    final readonly class KeysQuery
    {
        public function __invoke(string $currency): void
        {
            Cache::has('exchange_rates'); // report
            Cache::has($currency); // report
            Cache::has(CacheKey::exchangeRates->name); // report
            Cache::flush(); // report
            Cache::has(CacheKey::exchangeRates->value);
            Cache::has(CacheKey::exchangeRates->for($currency));
            Cache::many([CacheKey::exchangeRates->value, CacheKey::exchangeRates->for($currency)]);
            Cache::many(['exchange_rates']); // report
        }
    }
}

namespace Acme\Fixture\Actions\KeyFixtures {

    use Illuminate\Support\Facades\Cache;

    final readonly class ElsewhereAction
    {
        public function __invoke(): void
        {
            Cache::has('exchange_rates');
        }
    }
}
