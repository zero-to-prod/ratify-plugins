<?php

use Acme\Fixture\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ColumnString\ColumnString;
use Zerotoprod\RatifyPlugins\ColumnString\ColumnStringRule;
use Zerotoprod\RatifyPlugins\ColumnString\EnumDiscovery;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports strings that name a column', function () {
    $this->assertReportsMarkedLines(ColumnStringRule::class, __DIR__.'/Fixtures/ColumnStringRule.php');
});

it('rewrites what has one rewrite', function () {
    $this->useRule(ColumnStringRule::class);
    $this->fix(__DIR__.'/Fixtures/ColumnStringRule-fix.php', __DIR__.'/Fixtures/ColumnStringRule-fix.php.fixed');
});

it('knows the enum of a table by what its attribute says', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $Places = new Places([], FixtureRuleTestCase::root());
    $EnumDiscovery = new EnumDiscovery($ReflectionProvider, $Places, ['app/Sources/*/*.php'], Table::class);

    $this->useRule(new ColumnStringRule(new Boundaries($ReflectionProvider, $Places, ['persistence' => [Model::class, Builder::class]]), $ReflectionProvider, $EnumDiscovery, 'attribute', []));
    $this->fix(__DIR__.'/Fixtures/ColumnStringRule-fix.php', __DIR__.'/Fixtures/ColumnStringRule-fix.php.fixed');
});

it('leaves out an enum that cannot be loaded', function () {
    $folder = sys_get_temp_dir().'/enums-'.bin2hex(random_bytes(8));
    mkdir($folder);
    file_put_contents("$folder/Lost.php", "<?php\n\nnamespace Acme\Lost;\n\nenum Lost: string {}\n");

    try {
        expect(fn () => new EnumDiscovery(FixtureRuleTestCase::createReflectionProvider(), new Places([], $folder), ['*.php']))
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
    expect(fn () => new EnumDiscovery(FixtureRuleTestCase::createReflectionProvider(), new Places([], FixtureRuleTestCase::root()), $paths, $attribute))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a path' => [['app/Missing/*.php'], null, 'There are no files in app/Missing/*.php.'],
    'an attribute' => [['app/Sources/*/*.php'], 'Acme\Missing', 'The attribute is Acme\Missing, which does not exist.'],
    'files without an enum' => [['app/Models/*.php'], null, 'There is no enum in app/Models/*.php'],
    'enums without the attribute' => [['app/Sources/Mail/*.php'], Table::class, 'There is no enum with #[Acme\Fixture\Attributes\Table] in app/Sources/Mail/*.php'],
]);

it('refuses what would find less', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no paths' => [fn () => new ColumnString(paths: []), 'There are no paths'],
    'a table name' => [fn () => new ColumnString(paths: ['app/Sources/*/*.php'], tableName: 'snake'), 'tableName is snake, which is none of studly, singularStudly, attribute.'],
]);
