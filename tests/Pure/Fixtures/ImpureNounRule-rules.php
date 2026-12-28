<?php

namespace Acme\Fixture\Rules\Fixtures;

use Acme\Fixture\Actions\ShowOrderAction;
use Acme\Fixture\Integrations\Mail\DataModels\MessageModel;
use Acme\Fixture\Values\MessageIdValue;
use Illuminate\Support\Str;

readonly class ImpureRule
{
    public function impure(ShowOrderAction $ShowOrderAction): void
    {
        app(ShowOrderAction::class); // report
        config('app.name'); // report
        now(); // report
        time(); // report
        Str::random(); // report
        $ShowOrderAction->__invoke(null, new \Acme\Fixture\Models\User); // report
    }

    public function pure(string $url, MessageModel $MessageModel): bool
    {
        return str_starts_with($url, 'mail://') && MessageIdValue::parse($url) !== null && $MessageModel->subject !== '';
    }
}
