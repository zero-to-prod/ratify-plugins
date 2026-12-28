<?php

use Acme\Fixture\Attributes\Table;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\Laravel\ColumnString\ColumnString;
use Zerotoprod\RatifyPlugins\Laravel\ColumnString\ColumnStringRule;
use Zerotoprod\RatifyPlugins\Laravel\ColumnString\EnumDiscovery;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;

pest()->extend(FixtureRuleTestCase::class);

it('reports strings that name a column', function () {
    $this->assertRecipeReports('columnString', __DIR__.'/Fixtures/ColumnStringRule.php');
});

it('rewrites what has one rewrite', function () {
    $this->useRecipes('columnString');
    $this->fix(__DIR__.'/Fixtures/ColumnStringRule-fix.php', __DIR__.'/Fixtures/ColumnStringRule-fix.php.fixed');
});

it('knows the enum of a table by its name, without an attribute', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $EnumDiscovery = new EnumDiscovery($ReflectionProvider, new Places(FixtureRuleTestCase::root()), ['app/Sources/*/*.php']);

    $this->useRule(new ColumnStringRule(new Reflection($ReflectionProvider), $ReflectionProvider, $EnumDiscovery, []));
    $this->fix(__DIR__.'/Fixtures/ColumnStringRule-fix.php', __DIR__.'/Fixtures/ColumnStringRule-fix.php.fixed');
});

// PHPStan reads a class that PHP cannot load from its file, which its tests do not, so the lookup is asked by itself.
it('writes no case for a model that PHP cannot load', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $EnumDiscovery = new EnumDiscovery($ReflectionProvider, new Places(FixtureRuleTestCase::root()), ['app/Sources/*/*.php']);
    $Rule = new ColumnStringRule(new Reflection($ReflectionProvider), $ReflectionProvider, $EnumDiscovery, []);

    expect(new ReflectionMethod($Rule, 'caseOf')->invoke($Rule, 'Acme\Fixture\Models\Unloadable', 'email'))->toBeNull();
});

it('leaves out an enum that cannot be loaded', function () {
    $folder = sys_get_temp_dir().'/enums-'.bin2hex(random_bytes(8));
    mkdir($folder);
    file_put_contents("$folder/Lost.php", "<?php\n\nnamespace Acme\Lost;\n\nenum Lost: string {}\n");

    try {
        expect(fn () => new EnumDiscovery(FixtureRuleTestCase::createReflectionProvider(), new Places($folder), ['*.php']))
            ->toThrow(InvalidArgumentException::class, 'There is no enum in *.php');
    } finally {
        unlink("$folder/Lost.php");
        rmdir($folder);
    }
});

it('refuses to look for what is not there', function (array $paths, ?string $attribute, string $message) {
    /**
     * @var list<string> $paths
     * @var class-string|null $attribute
     */
    expect(fn () => new EnumDiscovery(FixtureRuleTestCase::createReflectionProvider(), new Places(FixtureRuleTestCase::root()), $paths, $attribute))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a path' => [['app/Missing/*.php'], null, 'There are no files in app/Missing/*.php.'],
    'an attribute' => [['app/Sources/*/*.php'], 'Acme\Missing', 'The attribute is Acme\Missing, which does not exist.'],
    'files without an enum' => [['app/Models/*.php'], null, 'There is no enum in app/Models/*.php'],
    'enums without the attribute' => [['app/Sources/Mail/*.php'], Table::class, 'There is no enum with #[Acme\Fixture\Attributes\Table] in app/Sources/Mail/*.php'],
]);

it('refuses what would find less', function () {
    new ColumnString(paths: []);
})->throws(InvalidArgumentException::class, 'There are no paths');
