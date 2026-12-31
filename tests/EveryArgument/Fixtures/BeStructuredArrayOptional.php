<?php

namespace Acme\Fixture\Fixtures\BeStructuredArrayOptional;

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function optional(): void
{
    Recorder::take([]);

    Recorder::take(['key' => SessionKey::pendingOrder->value]); // report
    Recorder::take([CacheKey::exchangeRates->value => 'literal']); // report
}
