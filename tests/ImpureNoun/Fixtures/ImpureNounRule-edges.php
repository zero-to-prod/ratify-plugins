<?php

namespace Acme\Fixture\Values\ImpureEdges;

use DateTimeImmutable;
use Illuminate\Support\Str;

readonly class EdgeValue
{
    public function impure(\Acme\Fixture\Actions\ShowOrderAction $ShowOrderAction, ?\SplFileObject $Nullable): object
    {
        new DateTimeImmutable; // report
        readfile('a'); // report
        touch('a'); // report
        file_get_contents(...); // report
        FILE_GET_CONTENTS('a'); // report
        is_file('a'); // report
        gmdate('Y'); // report
        strtotime('now'); // report
        new DateTimeImmutable('now'); // report
        new DateTimeImmutable('tomorrow 10:00'); // report
        Str::UUID(); // report
        Str::uuid(...); // report
        $Nullable?->fgets(); // report
        new \Acme\Fixture\Models\User; // report
        $ShowOrderAction(null, new \Acme\Fixture\Models\User); // report

        return new class
        {
            public function impure(): int
            {
                return time(); // report
            }
        };
    }

    public function pure(string $date, \Closure $Closure): DateTimeImmutable
    {
        $Closure();
        new DateTimeImmutable('2020-01-01 +1 day');
        array_map(trim(...), []);

        return new DateTimeImmutable($date);
    }
}
