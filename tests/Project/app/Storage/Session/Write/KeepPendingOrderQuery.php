<?php

namespace Acme\Fixture\Storage\Session\Write;

use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Storage\Session\DataModels\PendingOrderModel;
use Illuminate\Support\Facades\Session;

final readonly class KeepPendingOrderQuery
{
    public function __invoke(PendingOrderModel $PendingOrder): void
    {
        Session::put(SessionKey::pendingOrder->value, $PendingOrder->toArray());
    }
}
