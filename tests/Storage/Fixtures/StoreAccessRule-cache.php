<?php

namespace Acme\Fixture\Actions\Fixtures {

    use Illuminate\Cache\CacheManager;
    use Illuminate\Contracts\Cache\Factory;
    use Illuminate\Contracts\Cache\Repository;
    use Illuminate\Support\Facades\Cache;

    class CachingAction
    {
        public function uses(Repository $Repository, Factory $Factory, CacheManager $CacheManager): void
        {
            Cache::get('a'); // report
            \Cache::flush(); // report
            Cache::store('redis')->get('a'); // report
            Cache::lock('a')->get(); // report
            cache(); // report
            array_map(cache(...), []); // report
            cache('a'); // report
            cache()->put('a', 1); // report
            $Repository->get('a'); // report
            $Factory->store(); // report
            $CacheManager->driver(); // report
            array_map($Repository->forget(...), []); // report
            collect(['a'])->get(0);
        }
    }
}

namespace Acme\Fixture\Storage\Cache\Write\Fixtures {

    use Illuminate\Support\Facades\Cache;

    class FlushCacheQuery
    {
        public function __invoke(): bool
        {
            return Cache::flush();
        }
    }
}
