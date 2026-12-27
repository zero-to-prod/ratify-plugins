<?php

namespace Fixtures\QueryOptions\Read {

    use Acme\Fixture\Models\Order;

    class EntryQuery
    {
        public function handle(): mixed
        {
            return (new Order)->newQuery()->get(); // report
        }
    }

    class NoHandleQuery // report
    {
        public function __invoke(): mixed
        {
            return Order::query()->get();
        }
    }

    class ForbiddenQuery
    {
        public function handle(): mixed
        {
            return Order::query()->latest()->get(); // report
        }
    }
}

namespace Fixtures\QueryOptions\Write {

    use Acme\Fixture\Models\Order;

    class CountQuery
    {
        public function handle(string $id): int
        {
            return Order::query()->whereKey($id)->delete();
        }
    }

    class BoolQuery
    {
        public function handle(string $id): bool // report
        {
            return Order::query()->whereKey($id)->delete() === 1;
        }
    }
}
