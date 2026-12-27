<?php

use Tests\PestArch\PlantedProject;
use Zerotoprod\Ratify\PluginSet;
use Zerotoprod\RatifyPlugins\ConfigIsInjected\ConfigIsInjected;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** @return array<string, bool> */
function resultsOfConfig(string $view, string $statement): array
{
    return PlantedProject::results(
        ['views/planted.blade.php' => $view, 'src/Planted.php' => "<?php namespace Acme\Planted; class Planted { public function run(): void { $statement; } }"],
        [new PestArch, new PhpStan(9, ['src']), new ConfigIsInjected(except: ['Acme\Planted\Boot'], views: 'views')],
    );
}

it('fails for a view that reads configuration', function (string $view, bool $passes) {
    expect(resultsOfConfig($view, 'trim("one")'))->toBe([ConfigIsInjected::views => $passes, ConfigIsInjected::env => true]);
})->with([
    'the function' => ["{{ config('app.name') }}", false],
    'the facade' => ["{{ Config::get('app.name') }}", false],
    'the import of the facade' => ['@use(Illuminate\Support\Facades\Config)', false],
    'the container' => ["{{ app('config')->get('app.name') }}", false],
    'what is only named config' => ['{{ $config }}', true],
]);

it('fails for a class that reads the environment', function () {
    expect(resultsOfConfig('{{ $name }}', 'env("APP_NAME")'))->toBe([ConfigIsInjected::views => true, ConfigIsInjected::env => false]);
});

it('gives each part what to do instead', function () {
    $PluginSet = new PluginSet([
        new PestArch, new PhpStan(9, ['src']), new ConfigIsInjected(except: ['Acme\Planted\Boot'], views: 'views', instead: 'Take a model.'),
    ]);

    expect($PluginSet->read(PhpStanRule::class)[0])->toMatchObject(['entry' => 'config', 'except' => ['Acme\Planted\Boot']])
        ->and($PluginSet->read(PhpStanRule::class)[0]->options)->toMatchArray(['message' => 'Configuration is read here. Take a model.'])
        ->and(array_column($PluginSet->read(ForbiddenText::class), 'message'))->toBe(['Take a model.']);
});
