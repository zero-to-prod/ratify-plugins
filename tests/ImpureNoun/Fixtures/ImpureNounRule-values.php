<?php

namespace Acme\Fixture\Values\Fixtures;

use Acme\Fixture\Actions\ShowOrderAction;
use Acme\Fixture\Values\RevisionValue;
use Illuminate\Support\Str;

readonly class ImpureValue
{
    public function __construct(public string $value) {}

    public function impure(ShowOrderAction $ShowOrderAction): void
    {
        app(ShowOrderAction::class); // report
        config('app.name'); // report
        time(); // report
        file_get_contents('a'); // report
        Str::random(); // report
        $ShowOrderAction->__invoke(null, new \Acme\Fixture\Models\User); // report
    }

    public function pure(): self
    {
        RevisionValue::first();

        return new self(Str::lower(trim($this->value)));
    }
}
