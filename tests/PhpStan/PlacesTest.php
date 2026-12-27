<?php

use Symfony\Component\Process\Process;
use Tests\PhpStan\Fixtures\PlantedRule;
use Zerotoprod\Ratify\Problem;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstruction;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

// What a rule is about, which would report nothing when it is not there or not looked at.

/** A project of its own, which is removed after the test. */
function placesRoot(): string
{
    static $root;

    if ($root === null) {
        $root = sys_get_temp_dir().'/places-'.bin2hex(random_bytes(8));
        mkdir("$root/src/Orders", recursive: true);
        mkdir("$root/routes");
        file_put_contents("$root/src/Orders/Place.php", '<?php namespace Acme\Orders; final class Place {} final class Several {}');
        file_put_contents("$root/routes/web.php", '<?php');
        $root = (string) realpath($root);
        register_shutdown_function(fn () => new Process(['rm', '-rf', $root])->run());
    }

    return $root;
}

/** @param  list<string>|null  $in */
function placesDefinition(?array $in, string ...$paths): Ratify
{
    return new Ratify(
        placesRoot(),
        [new PhpStan(level: 0, paths: $paths === [] ? ['src'] : array_values($paths)), ...$in === null ? [] : [new PhpStanRule(PlantedRule::class, in: $in)]],
        ['Acme' => 'src'],
    );
}

/** @return list<string> */
function placeProblems(Ratify $Ratify): array
{
    return array_map(fn (Problem $Problem): string => "{$Problem->kind->value}: $Problem->message", $Ratify->problems());
}

it('reports a namespace that is not there, to ratify and to PHPStan', function () {
    $Ratify = placesDefinition(['Acme\Ordrs']);

    expect(placeProblems($Ratify))->toBe(['missingFolder: There is no Acme\Ordrs, which '.PlantedRule::class.' is about.'])
        ->and(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->toThrow(InvalidArgumentException::class, 'is about Acme\Ordrs, and there is no such folder or class');
});

it('takes a class that shares a file, and a namespace in another case', function (string $place) {
    $Ratify = placesDefinition([$place]);

    expect(placeProblems($Ratify))->toBeEmpty()
        ->and($Ratify->tool(PhpStan::class)->config($Ratify))->toHaveKey('services');
})->with(['Acme\Orders\Several', 'Acme\orders', 'Acme\<Module>', 'src/<Module>', 'src/**', 'Acme\**\Orders']);

it('reports a place where PHPStan does not look', function () {
    expect(placeProblems(placesDefinition(['routes/'])))->toBe(['unchecked: '.PlantedRule::class.' is about routes/, where no tool that reads it looks.'])
        ->and(placeProblems(placesDefinition(['routes/'], 'src', 'routes')))->toBeEmpty();
});

it('names neither a layer, a `**` nor a whole path', function () {
    $PhpStanRule = new PhpStanRule(PlantedRule::class, in: ['app', 'Acme\**\Read', '/tmp/one', '\Acme\Orders'], mustExist: ['app/<Name>']);

    expect($PhpStanRule->places())->toBe(['Acme\Orders', 'app/*']);
});

it('reports a layer of ModelConstruction that is not there', function () {
    $Ratify = new Ratify(
        placesRoot(),
        [new PhpStan(level: 0, paths: ['src']), new ModelConstruction('one', layer: 'Acme\Gone', builders: ['from'], argument: 'any', message: 'No.')],
        ['Acme' => 'src'],
    );

    expect(placeProblems($Ratify))->toBe(['missingFolder: There is no Acme\Gone, which '.$Ratify->all(PhpStanRule::class)[0]->key().' is about.'])
        ->and(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->toThrow(InvalidArgumentException::class, 'is about Acme\Gone');
});
