<?php

namespace Fixtures\StoreKeyRule;

use Acme\Fixture\Enums\SessionKey;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Session;

class Other
{
    public function session(string $key): self
    {
        return $this;
    }
}

function keys(Request $Request, string $key, ?Store $Store, Other $Other): void
{
    session()->get('name'); // report
    session($key); // report
    session(['name' => 1]); // report
    Session::put($key, 1); // report
    $Request->session()->forget('name'); // report
    session()->all(); // report
    session()->get(SessionKey::pendingOrder->value);
    Session::pull(SessionKey::pendingOrder->value);
    $Request->session()->regenerateToken();
    session()->invalidate();
    session(SessionKey::pendingOrder->value.'.return');
    session(['name' => 1, SessionKey::pendingOrder->value => 1]); // report
    session([SessionKey::pendingOrder->value => 1]);
    Session::hasAny([SessionKey::pendingOrder->value, 'name']); // report
    Session::hasAny([SessionKey::pendingOrder->value, SessionKey::errors->value]);
    Session::only([SessionKey::pendingOrder->value]);
    Session::except([SessionKey::pendingOrder->value]);
    Session::only([...[$key]]); // report
    Session::token();
    $Store?->get('name'); // report
    $Store?->get(SessionKey::pendingOrder->value);
    $Request?->session()?->get('name'); // report
    session()->get(SessionKey::pendingOrder->name); // report
    $Other->session('name');
    Session::put(value: 1, key: SessionKey::errors->value);
    Session::put(value: SessionKey::errors->value, key: 'name'); // report
    Session::put(value: 1); // report
    \Session::put('name', 1); // report
}
