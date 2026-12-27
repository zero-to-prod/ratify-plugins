<?php

namespace Acme\Fixture\Mappers\Fixtures;

use Acme\Fixture\Actions\ShowOrderAction;
use Acme\Fixture\Helpers\Money;
use Acme\Fixture\Routes\Web;
use Illuminate\Support\Carbon;

readonly class ImpureMapper
{
    public function impure(ShowOrderAction $ShowOrderAction): void
    {
        url('a'); // report
        request(); // report
        config('app.name'); // report
        app(ShowOrderAction::class); // report
        now(); // report
        Carbon::now(); // report
        $ShowOrderAction->__invoke(null, new \Acme\Fixture\Models\User); // report
    }

    public function pure(string $baseUrl, Carbon $Carbon): string
    {
        return $baseUrl.Web::orderPattern->uri().Money::format(100).$Carbon->toIso8601String().collect(['a'])->implode('');
    }
}
