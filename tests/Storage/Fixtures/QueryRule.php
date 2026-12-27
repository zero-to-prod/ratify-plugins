<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Read\Fixtures {

    use Acme\Fixture\Models\Order;
    use Acme\Fixture\Models\User;
    use Acme\Fixture\Storage\DB\Pgsql\Models\OrderModel;
    use Acme\Fixture\Values\EmailAddressValue;

    class GoodQuery
    {
        public function __invoke(string $id): ?OrderModel
        {
            return Order::query()->whereKey($id)->limit(1)->get()->map(OrderModel::of(...))->first();
        }
    }

    class ListQuery
    {
        /**
         * @param  array<int, string>  $ids
         *
         * @return array<int, OrderModel>
         */
        public function __invoke(array $ids): array
        {
            return Order::query()->whereIn('id', $ids)->get()->map(OrderModel::of(...))->all();
        }
    }

    class ExistsQuery
    {
        public function __invoke(EmailAddressValue $EmailAddress): bool
        {
            return User::query()->where('email', $EmailAddress->reveal())->exists();
        }
    }

    class ModelQuery
    {
        public function __invoke(string $id): Order // report
        {
            return Order::query()->findOrFail($id);
        }
    }

    class ModelArgumentQuery
    {
        public function __invoke(Order $Order): OrderModel // report
        {
            return OrderModel::of(Order::query()->findOrFail($Order->id));
        }
    }

    class TwoStatementQuery
    {
        public function __invoke(string $id): OrderModel // report
        {
            $Order = Order::query()->findOrFail($id);

            return OrderModel::of($Order);
        }
    }

    class BranchQuery
    {
        public function __invoke(?string $id): ?OrderModel
        {
            return $id === null ? null : OrderModel::of(Order::query()->findOrFail($id)); // report
        }
    }

    class ClosureQuery
    {
        public function __invoke(string $id): OrderModel
        {
            return OrderModel::of(Order::query()->where(fn ($query) => $query)->findOrFail($id)); // report
        }
    }

    class FunctionQuery
    {
        public function __invoke(string $id): OrderModel
        {
            return OrderModel::of(Order::query()->findOrFail(trim($id))); // report
        }
    }

    class WritingReadQuery
    {
        public function __invoke(string $id): OrderModel
        {
            return OrderModel::of(Order::query()->create(['id' => $id])); // report
        }
    }

    class QuietQuery
    {
        public function __invoke(string $id): bool
        {
            return Order::query()->findOrFail($id)->deleteQuietly(); // report
        }
    }

    class NestedQuery
    {
        public function __invoke(string $id): ?OrderModel
        {
            return Order::query()->whereIn('id', User::query()->select('id'))->limit(1)->get()->map(OrderModel::of(...))->first(); // report
        }
    }

    class EagerQuery
    {
        public function __invoke(string $id): OrderModel
        {
            return OrderModel::of(Order::query()->with('author')->findOrFail($id)); // report
        }
    }

    class DynamicQuery
    {
        public function __invoke(string $name): OrderModel
        {
            return OrderModel::of(Order::query()->{$name}()); // report
        }
    }

    class StaticQuery
    {
        public function __invoke(string $id): OrderModel
        {
            return OrderModel::of(Order::findOrFail($id)); // report
        }
    }

    class HelperQuery // report
    {
        public function __invoke(string $id): OrderModel
        {
            return $this->find($id);
        }

        private function find(string $id): OrderModel
        {
            return OrderModel::of(Order::query()->findOrFail($id));
        }
    }
}

namespace Acme\Fixture\Storage\DB\Pgsql\Write\Fixtures {
    use Acme\Fixture\Models\Order;

    class GoodQuery
    {
        public function __invoke(string $id): bool
        {
            return Order::query()->whereKey($id)->delete() === 1;
        }
    }

    class CountQuery
    {
        public function __invoke(string $id): int // report
        {
            return Order::query()->whereKey($id)->update(['note' => null]);
        }
    }

    class TransactionQuery
    {
        public function __invoke(): bool
        {
            return Order::query()->getConnection()->commit() === null; // report
        }
    }

    class UpsertQuery
    {
        public function __invoke(string $id): bool
        {
            return Order::query()->updateOrCreate(['id' => $id])->wasRecentlyCreated; // report
        }
    }
}
