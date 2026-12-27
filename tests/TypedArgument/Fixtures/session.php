<?php

namespace Fixtures\TypedArgument;

use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Storage\Session\DataModels\PendingOrderModel;
use Illuminate\Support\Facades\Session;

function values(array $data, PendingOrderModel $PendingOrderModel): void
{
    session()->put(SessionKey::pendingOrder->value, ['a' => 1]); // report
    Session::put(SessionKey::pendingOrder->value, $data); // report
    Session::flash(SessionKey::pendingOrder->value, 'text'); // report
    Session::put(SessionKey::pendingOrder->value, $PendingOrderModel->toArray());
    Session::flash(SessionKey::pendingOrder->value);
    session()->put([SessionKey::pendingOrder->value => ['a' => 1]]); // report
    session([SessionKey::pendingOrder->value => []]); // report
    session([SessionKey::pendingOrder->value => $PendingOrderModel->toArray()]);
    session(SessionKey::pendingOrder->value);
    session(SessionKey::pendingOrder->value, 'default');
    session()->replace([SessionKey::pendingOrder->value => $data]); // report
    Session::put(value: $data, key: SessionKey::pendingOrder->value); // report
    Session::put([SessionKey::pendingOrder->value => $PendingOrderModel->toArray()]);
}
