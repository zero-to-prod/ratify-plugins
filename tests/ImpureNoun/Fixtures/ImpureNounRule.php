<?php

namespace Acme\Fixture\Http\Props\Fixtures;

use Acme\Fixture\Actions\ShowOrderAction;
use Acme\Fixture\Traits\DataModel;
use Acme\Fixture\Values\MessageIdValue;
use Illuminate\Support\Str;

readonly class ImpureProps
{
    use DataModel;

    public function impure(ShowOrderAction $ShowOrderAction): void
    {
        app(ShowOrderAction::class); // report
        url('a'); // report
        config('app.name'); // report
        now(); // report
        time(); // report
        Str::random(); // report
        new \Vendor\Missing\Thing; // report
        $ShowOrderAction->__invoke(null, new \Acme\Fixture\Models\User); // report
    }

    public function pure(string $name): string
    {
        // Not seen, as its name is unknown.
        $name();
        \vendor\missing\helper();
        self::from([]);

        return Str::lower(trim((string) new MessageIdValue('id'))).collect([1])->implode('');
    }
}

class NoNoun
{
    public function impure(): void
    {
        now();
    }
}
