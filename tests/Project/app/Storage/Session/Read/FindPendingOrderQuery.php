<?php

namespace Acme\Fixture\Storage\Session\Read;

use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Storage\Session\DataModels\PendingOrderModel;
use Illuminate\Support\Facades\Session;

final readonly class FindPendingOrderQuery
{
    public function __invoke(): PendingOrderModel
    {
        return PendingOrderModel::from((array) Session::get(SessionKey::pendingOrder->value));
    }
}
