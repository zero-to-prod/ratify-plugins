<?php

namespace Acme\Fixture\Fixtures\BeValueOfInt;

use Acme\Fixture\Enums\StatusCode;

final class Recorder
{
    public static function take(mixed $value): void {}
}

function statuses(StatusCode $status, ?StatusCode $nullable, mixed $anything): void
{
    Recorder::take(StatusCode::ok->value);
    Recorder::take($status->value);
    Recorder::take(StatusCode::notFound->value);
    Recorder::take(StatusCode::ok); // report
    Recorder::take(StatusCode::ok->name); // report
    Recorder::take(200); // report
    Recorder::take('200'); // report
    Recorder::take($anything->value); // report
    Recorder::take($status); // report
    Recorder::take($nullable?->value); // report
}
