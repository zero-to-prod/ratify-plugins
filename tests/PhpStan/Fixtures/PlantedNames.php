<?php

namespace Tests\PhpStan\Fixtures;

/** What rules share, as a PhpStanService. */
final readonly class PlantedNames
{
    /** @param  list<string>  $names */
    public function __construct(public array $names) {}
}
