<?php

namespace Acme\Fixture\Storage\Session\Read\Fixtures {

    use Acme\Fixture\Enums\SessionKey;
    use Acme\Fixture\Storage\Session\DataModels\PendingOrderModel;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Session;

    final readonly class GoodReadQuery
    {
        public function __invoke(): PendingOrderModel
        {
            return PendingOrderModel::from((array) Session::get(SessionKey::pendingOrder->value));
        }
    }

    final readonly class HasQuery
    {
        public function __invoke(): bool
        {
            return Session::has(SessionKey::pendingOrder->value);
        }
    }

    final readonly class PullingQuery
    {
        public function __invoke(): PendingOrderModel
        {
            return PendingOrderModel::from((array) Session::pull(SessionKey::pendingOrder->value)); // report
        }
    }

    final readonly class MixedQuery
    {
        public function __invoke(): mixed // report
        {
            return Session::get(SessionKey::pendingOrder->value);
        }
    }

    final readonly class TwoStatementQuery
    {
        public function __invoke(): bool // report
        {
            $has = Session::has(SessionKey::pendingOrder->value);

            return $has;
        }
    }

    final readonly class BranchingQuery
    {
        public function __invoke(): bool
        {
            return Session::has(SessionKey::pendingOrder->value) && true; // report
        }
    }

    final readonly class RequestQuery
    {
        public function __invoke(Request $Request): bool // report
        {
            return $Request->hasSession(); // report
        }
    }
}

namespace Acme\Fixture\Storage\Session\Write\Fixtures {

    use Acme\Fixture\Enums\SessionKey;
    use Acme\Fixture\Storage\Session\DataModels\PendingOrderModel;
    use Illuminate\Support\Facades\Session;

    final readonly class GoodWriteQuery
    {
        public function __invoke(PendingOrderModel $PendingOrder): void
        {
            Session::put(SessionKey::pendingOrder->value, $PendingOrder->toArray());
        }
    }

    final readonly class TwoCallQuery
    {
        public function __invoke(): void // report
        {
            Session::invalidate();
            Session::regenerateToken();
        }
    }

    final readonly class ReturningQuery
    {
        public function __invoke(): bool // report
        {
            return Session::invalidate();
        }
    }

    final readonly class DriverQuery
    {
        public function __invoke(): void
        {
            Session::driver()->flush(); // report
        }
    }

    final readonly class ExtraMethodQuery // report
    {
        public function __invoke(): void
        {
            Session::flush();
        }

        public function other(): void {}
    }
}
