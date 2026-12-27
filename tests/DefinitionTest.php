<?php

use Tests\Project;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Difference;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

// What a definition shows of the plugins, which is how a project sees that a change checks less.

/** @return array<string, mixed> */
function shown(Ratify $Ratify): array
{
    /** @var array<string, mixed> */
    return json_decode((string) json_encode($Ratify, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
}

it('shows the settings of every tool, by its name', function (string $file) {
    expect(shown(Ratify::load(Project::root()."/$file"))['tools'])->toHaveKey('phpstan');
})->with(['this package' => 'ratify.php', 'the project of the fixtures' => 'tests/Project/ratify.php']);

/** @param  array<Contribution|Preset|Exempt>  $define */
function definitionWith(array $define): Ratify
{
    return new Ratify(Project::root().'/tests/Project', array_values($define), ['Acme\Fixture' => 'app']);
}

it('is weaker when more is left out', function (array $before, array $after) {
    $Before = shown(definitionWith($before));

    expect(new Difference($Before, shown(definitionWith($after)))->mayBeWeaker())->toBeTrue()
        ->and(new Difference($Before, $Before)->changes)->toBeEmpty();
})->with([
    'by PHPStan' => [
        [new PhpStan(9, ['app'], layers: Layer::class)],
        [new PhpStan(9, ['app'], excludePaths: ['app/Models'], layers: Layer::class)],
    ],
    'by a rule' => [
        [new PhpStan(9, ['app']), new ForbiddenCode('todo', 'Remove it.', comments: '/TODO/')],
        [new PhpStan(9, ['app']), new ForbiddenCode('todo', 'Remove it.', comments: '/TODO/', except: ['app/Models'])],
    ],
]);

it('turns off an identifier of PHPStan where it is exempt', function () {
    $Ratify = definitionWith([
        new Exempt([Layer::models, 'app/Helpers/Money.php'], from: 'property.uninitializedReadonly', because: 'A test.'),
        new Exempt('app/Rules', from: 'return.type', because: 'A test.', mayChangeNothing: true),
        new PhpStan(9, ['app'], layers: Layer::class),
    ]);
    $root = $Ratify->root;

    expect($Ratify->tool(PhpStan::class)->config($Ratify))->toHaveKey('parameters.ignoreErrors', [
        ['identifier' => 'property.uninitializedReadonly', 'path' => "$root/app/Models/*"],
        ['identifier' => 'property.uninitializedReadonly', 'path' => "$root/app/Helpers/Money.php"],
        ['identifier' => 'return.type', 'path' => "$root/app/Rules/*", 'reportUnmatched' => false],
    ]);
});

it('refuses a layer without a folder', function () {
    $Ratify = new Ratify(Project::root(), [new PhpStan(9, ['src'], layers: Layer::class)], ['Acme\Fixture' => 'src']);

    expect(fn () => $Ratify->tool(PhpStan::class)->config($Ratify))->toThrow(InvalidArgumentException::class, 'and there is no such folder.');
});

it('leaves a Rule its name, and takes its exemption for none of its tools', function () {
    $Ratify = definitionWith([new PestArch, new PhpStan(9, ['app'])]);

    expect($Ratify->tool(PhpStan::class)->owns('dataModels.kind', $Ratify))->toBeTrue();
});

it('writes the settings of PHPStan once, to a file that is named for them', function () {
    // A path of its own, so that the file is not there.
    $Ratify = definitionWith([new PhpStan(9, ['app/'.bin2hex(random_bytes(8))])]);
    $file = $Ratify->tool(PhpStan::class)->file($Ratify);

    try {
        expect($file)->toBeFile()->and($Ratify->tool(PhpStan::class)->file($Ratify))->toBe($file);
    } finally {
        unlink($file);
    }
});
