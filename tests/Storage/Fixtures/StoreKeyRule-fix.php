<?php

namespace Fixtures\StoreKeyFix;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

function keys(Request $Request): void
{
    session('pending_order');
    session()->get('pending_order'); session('unknown');
    Session::put('pending_order', 1);
    $Request->session()->forget('pending_order'.$Request->path());
    session(['pending_order' => 1]);
    Session::only('pending_order');
}
