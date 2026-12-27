<?php

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpParser\Node\Stmt\Nop;
use PHPStan\Analyser\CollectedDataEmitter;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ArrayType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

/** @param  array<string, list<string>>  $layers */
function places(array $layers = []): Places
{
    return new Places([...$layers, 'ours' => ['Acme\Ours']], FixtureRuleTestCase::root());
}

/** @param  array<string, list<string>>  $layers */
function boundaries(array $layers = [], string ...$clients): Boundaries
{
    return new Boundaries(FixtureRuleTestCase::createReflectionProvider(), places($layers), ['client' => array_values($clients)]);
}

it('matches namespaces and classes by pattern', function (string $pattern, string $class, bool $isIn) {
    expect(places()->isIn($class, $pattern))->toBe($isIn);
})->with([
    'a class within' => ['Acme\Values', 'Acme\Values\Money', true],
    'whatever its case' => ['acme\values', 'Acme\Values\Money', true],
    'the namespace itself' => ['Acme\Values', 'Acme\Values', true],
    'a name that only begins like it' => ['Acme\Values', 'Acme\ValuesOld\Money', false],
    'one segment' => ['Acme\<Connection>\Read', 'Acme\Pgsql\Read\Find', true],
    'one segment, with none there' => ['Acme\<Connection>\Read', 'Acme\Read\Find', false],
    'one segment, with two there' => ['Acme\*\Read', 'Acme\A\B\Read\Find', false],
    'any depth' => ['Acme\**\Read', 'Acme\A\B\Read\Find', true],
    'part of a segment' => ['Acme\*Client', 'Acme\MailClient', true],
    'the same name again' => ['Acme\<System>\<System>Client', 'Acme\Mail\MailClient', true],
    'another name instead' => ['Acme\<System>\<System>Client', 'Acme\Mail\PostClient', false],
    'letters outside ASCII' => ['Acme\<System>\Read', 'Acme\Größe\Read\Find', true],
    'no class' => ['Acme', '', false],
]);

it('takes a name in lower case for a layer', function () {
    $Boundaries = places(['values' => ['Acme\Values'], 'casts' => []]);

    expect($Boundaries->isIn('Acme\Values\Money', 'casts', 'values'))->toBeTrue()
        ->and($Boundaries->isIn('Acme\Ours\Thing', 'ours'))->toBeTrue()
        ->and($Boundaries->isIn('Acme\Values\Money', 'casts'))->toBeFalse()
        ->and($Boundaries->has('casts'))->toBeFalse()
        ->and($Boundaries->describe('casts', 'values', 'ours'))->toBe('Acme\Values or Acme\Ours')
        ->and(fn () => $Boundaries->isIn('Acme\Values\Money', 'valeus'))->toThrow(InvalidArgumentException::class, 'valeus');
});

it('asks a check only where in and except say', function (?array $in, array $except, string $file, bool $isAsked) {
    /**
     * @var list<string>|null $in
     * @var list<string> $except
     */
    $Scope = Mockery::mock(Scope::class, CollectedDataEmitter::class, NodeCallbackInvoker::class, DependencyTracker::class);
    $Scope->shouldReceive('getTraitReflection', 'getClassReflection', 'getNamespace')->andReturnNull();
    $Scope->shouldReceive('getFile')->andReturn(FixtureRuleTestCase::root()."/$file");
    assert($Scope instanceof Scope && $Scope instanceof CollectedDataEmitter && $Scope instanceof NodeCallbackInvoker && $Scope instanceof DependencyTracker);
    $Check = Mockery::mock(NodeCheck::class);
    $Check->shouldReceive('findings')->andReturn([new Finding(1, 'No.')]);
    assert($Check instanceof NodeCheck);

    expect(new PlacedRule(places(), $Check, $in, $except)->processNode(new Nop, $Scope) !== [])->toBe($isAsked);
})->with([
    'everywhere' => [null, [], 'app/New/A.php', true],
    'nowhere' => [[], [], 'app/New/A.php', false],
    'in a folder' => [['app/Storage'], [], 'app/Storage/DB/A.php', true],
    'in another' => [['app/Storage'], [], 'app/New/A.php', false],
    'in one that only begins like it' => [['app/Storage'], [], 'app/StorageOld/A.php', false],
    'in an excepted folder within' => [['app/'], ['app/Storage/DB'], 'app/Storage/DB/A.php', false],
    'a file excepted' => [null, ['ratify.php'], 'ratify.php', false],
    'a file that only begins like it' => [null, ['ratify.php'], 'ratify.php.php', true],
    'a glob' => [['routes/*.php'], [], 'routes/web.php', true],
    'a glob is one segment' => [['routes/*.php'], [], 'routes/Shop/web.php', false],
    'by its whole path' => [[FixtureRuleTestCase::root().'/app/Storage'], [], 'app/Storage/DB/A.php', true],
]);

it('refuses a path that does not exist', function () {
    $Check = Mockery::mock(NodeCheck::class);
    assert($Check instanceof NodeCheck);
    new PlacedRule(places(), $Check, in: ['routes/', __DIR__, 'route/']);
})->throws(InvalidArgumentException::class, 'A rule names route/,');

it('finds the client of a call at any depth', function () {
    $Boundaries = boundaries(['calls' => ['Acme\<Region>\<System>\Requests']], 'Acme\<Region>\<System>\<System>Gateway', 'Acme\<Other>Gateway');

    expect($Boundaries->clientsOf('Acme\Eu\Mail\Requests\Send'))->toBe(['Acme\Eu\Mail\MailGateway'])
        ->and($Boundaries->isClient('Acme\Eu\Mail\MailGateway'))->toBeTrue()
        ->and($Boundaries->isClient('Acme\Eu\Mail\MailGateway\Inner'))->toBeFalse();
});

it('finds no names in a class that is elsewhere', function () {
    expect(places(['calls' => ['Acme\<System>\Requests']])->captured('Acme\Mail\Answers\Sent', 'calls'))->toBeEmpty();
});

it('refuses calls that no client is known for', function (string $client) {
    boundaries(['calls' => ['Acme\<System>\Requests']], $client);
})->with(['Acme\<Sytsem>\Gateway', 'Acme\*\Gateway'])->throws(InvalidArgumentException::class, 'no client for the calls in Acme\<System>\Requests');

it('names a pattern or class in a message as it is', function () {
    expect(places(['values' => ['Acme\Values']])->describe('values', '\Acme\Repositories'))->toBe('Acme\Values or Acme\Repositories');
});

it('refuses a class that does not exist', function () {
    new Boundaries(FixtureRuleTestCase::createReflectionProvider(), classes: ['dataModel' => [Collection::class, 'Acme\Missing']]);
})->throws(InvalidArgumentException::class, 'Acme\Missing, which does not exist');

it('tells what makes a DataModel from one', function () {
    $Boundaries = new Boundaries(FixtureRuleTestCase::createReflectionProvider(), classes: ['dataModel' => [Collection::class]]);

    expect($Boundaries->makesNouns(Collection::class))->toBeTrue()
        ->and($Boundaries->isNounClass(EloquentCollection::class))->toBeTrue()
        ->and($Boundaries->makesNouns(EloquentCollection::class))->toBeFalse()
        ->and(boundaries()->makesNouns(Collection::class))->toBeFalse();
});

it('knows what a query or call may take', function (Type $Type, bool $plain, bool $withArraysAndDates) {
    $Boundaries = new Boundaries(FixtureRuleTestCase::createReflectionProvider(), new Places(['values' => ['Carbon\CarbonInterval']]), classes: ['dataModel' => [Collection::class]]);

    expect($Boundaries->isInput($Type))->toBe($plain)
        ->and($Boundaries->isInput($Type, [DateTimeInterface::class], arrays: true))->toBe($withArraysAndDates);
})->with([
    'a scalar' => [fn (): Type => new StringType, true, true],
    'null or a scalar' => [fn (): Type => TypeCombinator::addNull(new StringType), true, true],
    'a DataModel' => [fn (): Type => new ObjectType(Collection::class), true, true],
    'a value' => [fn (): Type => new ObjectType('Carbon\CarbonInterval'), true, true],
    'an enum' => [fn (): Type => new ObjectType(RoundingMode::class), true, true],
    'a class named' => [fn (): Type => new ObjectType(DateTimeImmutable::class), false, true],
    'an array' => [fn (): Type => new ArrayType(new IntegerType, new StringType), false, true],
    'an array of anything' => [fn (): Type => new ArrayType(new IntegerType, new MixedType), false, false],
    'another class' => [fn (): Type => new ObjectType(stdClass::class), false, false],
]);
