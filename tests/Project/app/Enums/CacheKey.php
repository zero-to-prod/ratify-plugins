<?php

namespace Acme\Fixture\Enums;

enum CacheKey: string
{
    case exchangeRates = 'exchange_rates';

    public function for(string $suffix): string
    {
        return $this->value.':'.$suffix;
    }
}
