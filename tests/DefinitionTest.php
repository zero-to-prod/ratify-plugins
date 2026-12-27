<?php

use Tests\Project;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Difference;
use Zerotoprod\Ratify\Exemption;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;

// What a definition shows of the plugins, which is how a project sees that a change checks less.

/** @return array<string, mixed> */
function shown(Architecture $Architecture): array
{
    /** @var array<string, mixed> */
    return json_decode((string) json_encode($Architecture, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
}

it('shows the settings of every tool, by its name', function (string $file) {
    expect(json_encode(shown(Architecture::load(Project::root()."/$file")), JSON_UNESCAPED_SLASHES))->toContain('"pest":', '"phpstan":', '"rector":');
})->with(['this package' => 'architecture.php', 'the project of the fixtures' => 'tests/Project/architecture.php']);

/** @param  list<Plugin>  $plugins */
function definitionWith(array $plugins): Architecture
{
    return new Architecture(Project::root().'/tests/Project', Layer::class, 'Acme\Fixture', 'app', plugins: [new PestArch, ...$plugins]);
}

it('is weaker when PHPStan leaves out more', function () {
    $before = shown(definitionWith([new PhpStan(9, ['app'])]));

    expect(new Difference($before, shown(definitionWith([new PhpStan(9, ['app'], excludePaths: ['app/Models'])])))->weaker)->not->toBeEmpty()
        ->and(new Difference($before, $before)->weaker)->toBeEmpty();
});

it('turns off an identifier of PHPStan where it is exempt', function () {
    $Architecture = new Architecture(Project::root().'/tests/Project', Layer::class, 'Acme\Fixture', 'app', exemptions: [
        new Exemption(['property.uninitializedReadonly'], [Layer::models, 'app/Helpers/Money.php'], 'A test.'),
        new Exemption(['return.type'], ['app/Rules'], 'A test.', mayBeUnused: true),
    ], plugins: [new PhpStan(9, ['app'])]);
    $root = $Architecture->root;

    expect($Architecture->plugin(PhpStan::class)->config($Architecture))->toHaveKey('parameters.ignoreErrors', [
        ['identifier' => 'property.uninitializedReadonly', 'path' => "$root/app/Models/*"],
        ['identifier' => 'property.uninitializedReadonly', 'path' => "$root/app/Helpers/Money.php"],
        ['identifier' => 'return.type', 'path' => "$root/app/Rules/*", 'reportUnmatched' => false],
    ]);
});

it('writes the settings of PHPStan once, to a file that is named for them', function () {
    // A path of its own, so that the file is not there.
    $Architecture = definitionWith([new PhpStan(9, ['app/'.bin2hex(random_bytes(8))])]);
    $file = $Architecture->plugin(PhpStan::class)->file($Architecture);

    try {
        expect($file)->toBeFile()->and($Architecture->plugin(PhpStan::class)->file($Architecture))->toBe($file);
    } finally {
        unlink($file);
    }
});
