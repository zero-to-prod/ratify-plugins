<?php

use Symfony\Component\Process\Process;
use Tests\PhpStan\Fixtures\PlantedRule;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Problem;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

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
        [new PhpStan(paths: $paths === [] ? ['src'] : array_values($paths), level: 0), ...$in === null ? [] : [new PhpStanRule(PlantedRule::class, in: $in)]],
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
})->with(['Acme\Orders\Several', 'Acme\orders', 'Acme\<Module>', 'src/<Module>']);

it('reports a place where PHPStan does not look', function () {
    expect(placeProblems(placesDefinition(['routes/'])))->toBe(['unchecked: '.PlantedRule::class.' is about routes/, where no tool that reads it looks.'])
        ->and(placeProblems(placesDefinition(['routes/'], 'src', 'routes')))->toBeEmpty();
});

it('names no whole path, and nothing that may match nothing', function () {
    $PhpStanRule = new PhpStanRule(PlantedRule::class, in: ['/tmp/one', '\Acme\Orders', 'Acme\Later'], mayMatchNothing: ['Acme\Later'], mustExist: ['app/<Name>']);

    expect($PhpStanRule->places())->toBe(['Acme\Orders', 'app/*']);
});

it('refuses `**`', function (Closure $make, string $message) {
    expect($make)->toThrow(InvalidArgumentException::class, $message.' `**` is refused.');
})->with([
    'in `in`' => [fn () => new PhpStanRule(PlantedRule::class, in: ['src/**']), PlantedRule::class.' has src/**.'],
    'in `except`' => [fn () => new PhpStanRule(PlantedRule::class, except: ['Acme\**\Read']), PlantedRule::class.' has Acme\**\Read.'],
    'in `mustExist`' => [fn () => new PhpStanRule(PlantedRule::class, mustExist: ['Acme\**']), PlantedRule::class.' has Acme\**.'],
    'in a path that a rule is given' => [fn () => new Places(root: '/root')->isIn('/root/a/b.php', 'src/**'), 'A place has /root/src/**.'],
    'in a name that a rule is given' => [fn () => new Places()->isIn('Acme\A\Read', 'Acme\**\Read'), 'A place has Acme\**\Read.'],
]);

it('reports a place among the calls of a rule that is not there', function () {
    $Ratify = new Ratify(
        placesRoot(),
        [new PhpStan(paths: ['src'], level: 0), new ForbiddenCall(['Acme\Gone' => ['send'], 'Acme\Orders' => ['*']], instead: 'No.', name: 'one')],
        ['Acme' => 'src'],
    );

    expect(placeProblems($Ratify))->toBe(['missingFolder: There is no Acme\Gone, which '.$Ratify->all(PhpStanRule::class)[0]->key().' is about.'])
        ->and(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->toThrow(InvalidArgumentException::class, 'is about Acme\Gone');
});

it('reports an except that is not there, as ratify reports an in, and still builds the configuration', function () {
    $Ratify = new Ratify(placesRoot(), [new PhpStan(paths: ['src'], level: 0), new PhpStanRule(PlantedRule::class, except: ['Acme\Gone'])], ['Acme' => 'src']);

    expect(placeProblems($Ratify))->toBe(['missingFolder: There is no Acme\Gone, which '.PlantedRule::class.' is about.'])
        ->and(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->not->toThrow(InvalidArgumentException::class);
});

it('reports an except path that is not there, as ratify reports an in path, and still builds the configuration', function () {
    $Ratify = new Ratify(placesRoot(), [new PhpStan(paths: ['src'], level: 0), new PhpStanRule(PlantedRule::class, except: ['src/Gone'])], ['Acme' => 'src']);

    expect(placeProblems($Ratify))->toBe(['missingFolder: There is no src/Gone, which '.PlantedRule::class.' is about.'])
        ->and(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->not->toThrow(InvalidArgumentException::class);
});

it('names the except among the places of a rule, after in and before mustExist', function () {
    $PhpStanRule = new PhpStanRule(PlantedRule::class, in: ['Acme\Orders'], except: ['Acme\Gone', 'Acme\Orders\Place'], mayMatchNothing: ['Acme\Gone'], mustExist: ['app/<Name>']);

    expect($PhpStanRule->places())->toBe(['Acme\Orders', 'Acme\Orders\Place', 'app/*'])
        ->and($PhpStanRule->subjectPlaces())->toBe(['Acme\Orders', 'app/*']);
});

it('names an enum case in except by its value', function () {
    expect((new PhpStanRule(PlantedRule::class, except: [Layer::actions]))->places())->toBe(['Acme\Fixture\Actions']);
});
