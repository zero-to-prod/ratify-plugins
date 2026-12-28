<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\RatifyPlugins\Laravel\Calls;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

// The recipe for the views. Its rules are run over the fixtures of ForbiddenCode.

it('fails for a view that reads configuration', function (string $view, bool $passes) {
    $results = PlantedProject::results(
        ['views/planted.blade.php' => $view],
        [new PestArch, new ForbiddenText('configInViews', in: ['views'], pattern: Calls::configInText, message: 'Inject it.')],
    );

    expect($results)->toMatchArray(['configInViews' => $passes]);
})->with([
    'the function' => ["{{ config('app.name') }}", false],
    'the facade' => ["{{ Config::get('app.name') }}", false],
    'the import of the facade' => ['@use(Illuminate\Support\Facades\Config)', false],
    'the container' => ["{{ app('config')->get('app.name') }}", false],
    'what is only named config' => ['{{ $config }}', true],
]);
