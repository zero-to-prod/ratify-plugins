<?php

use Tests\PestArch\PlantedProject;
use Tests\Project;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;

enum NoArchTestLayer: string {}

/** @return array<string, string> a class that breaks each rule, and a view that does */
function brokenProject(): array
{
    return [
        'src/Broken.php' => '<?php namespace Acme\Planted; class Broken { public function end(): never { exit; } }',
        'views/broken.blade.php' => '{{ planted() }}',
        'views/whole.blade.php' => '{{ $planted }}',
    ];
}

/** @return list<ForbiddenFunctions|ForbiddenText> each rule as it is broken, and as it is not */
function plantedArchTests(): array
{
    return [
        new ForbiddenFunctions('functions', ['exit']),
        new ForbiddenFunctions('otherFunctions', ['env']),
        new ForbiddenText('text', 'views', '/planted\(/', 'Do not.'),
        new ForbiddenText('otherText', 'views', '/absent\(/', 'Do not.'),
    ];
}

it('fails for what is planted, and for nothing else', function () {
    expect(PlantedProject::results(brokenProject(), [new PestArch, ...plantedArchTests()]))->toBe([
        'functions' => false, 'otherFunctions' => true, 'text' => false, 'otherText' => true,
    ]);
});

it('gives each its exemption', function () {
    $results = PlantedProject::results(brokenProject(), [new PestArch, ...plantedArchTests()], [
        new Exemption(['functions'], ['Acme\Planted\Broken'], 'A class.'),
        new Exemption(['text'], ['views/broken.blade.php'], 'A file.'),
    ]);

    expect($results)->toHaveCount(4)->each->toBeTrue();
});

it('fails when there is no file to look for the text in', function () {
    expect(PlantedProject::results(['src/One.php' => '<?php namespace Acme\Planted; class One {}', 'views/one.txt' => ''], [new PestArch, new ForbiddenText('text', 'views', '/one/', 'Do not.')]))
        ->toBe(['text' => false]);
});

it('refuses a pattern that is not one', function () {
    expect(fn () => new ForbiddenText('text', 'views', '/(/', 'Do not.'))->toThrow(InvalidArgumentException::class, 'text has /(/ as its pattern, which is not a regular expression.');
});

/** @param  list<Exemption>  $exemptions */
function archTestArchitecture(array $exemptions = [], string $text = 'text'): Architecture
{
    return new Architecture(Project::root().'/tests/Project', NoArchTestLayer::class, 'Acme\Fixture', 'app', exemptions: $exemptions, plugins: [
        new PestArch, new ForbiddenFunctions('functions', ['exit']), new ForbiddenText($text, 'resources/views', '/one/', 'Do not.'),
    ]);
}

it('knows an arch test by its name, and refuses a misspelled one', function () {
    expect(archTestArchitecture([new Exemption(['functions', 'text', PestArch::phpPreset], ['app'], 'A test.')])->exemptions)->toHaveCount(1)
        ->and(fn () => archTestArchitecture([new Exemption(['function'], ['app'], 'A test.')]))
        ->toThrow(InvalidArgumentException::class, 'exemptions names function, which is a rule of none of the tools: pest.');
});

it('refuses two of different kinds with one name', function () {
    expect(fn () => archTestArchitecture(text: 'functions')->jsonSerialize())->toThrow(InvalidArgumentException::class, 'Two arch tests are named functions.')
        ->and(fn () => archTestArchitecture(text: PestArch::phpPreset)->jsonSerialize())->toThrow(InvalidArgumentException::class);
});
