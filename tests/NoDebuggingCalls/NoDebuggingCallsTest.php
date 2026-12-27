<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\RatifyPlugins\NoDebuggingCalls\NoDebuggingCalls;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\Rector\Rector;

it('fails for a call that ends the process, and for nothing else', function (string $statement, bool $passes) {
    $files = ['src/Planted.php' => "<?php namespace Acme\Planted; class Planted { public function run(): void { $statement; } }"];

    expect(PlantedProject::results($files, [new PestArch, new Rector(['src']), new NoDebuggingCalls]))->toMatchArray([NoDebuggingCalls::calls => $passes]);
})->with([
    'dd()' => ['dd(1)', false],
    'exit' => ['exit', false],
    'another call' => ['trim("one")', true],
]);
