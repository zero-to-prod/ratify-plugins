<?php

namespace Fixtures\NoConfigRule;

use Illuminate\Support\Facades\Config; // report

function read(object $app): void
{
    config('app.name'); // report
    Config::get('app.name'); // report
    app('config'); // report
    $app['config']; // report
    app('cache');
}
