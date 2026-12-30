<?php

use Acme\Fixture\Traits\DataModel;
use PhpParser\Node\Stmt\Nop;
use PHPStan\Analyser\CollectedDataEmitter;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Type\BooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NullType;
use PHPStan\Type\StringType;
use PHPStan\Type\VoidType;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\Implementing;
use Zerotoprod\Ratify\Selectors\In;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\Ratify\Selectors\Not;
use Zerotoprod\Ratify\Selectors\UsingTrait;
use Zerotoprod\RatifyPlugins\AllowedType\AllowedType;
use Zerotoprod\RatifyPlugins\EveryArgument\BeFrom;
use Zerotoprod\RatifyPlugins\EveryArgument\BeOfType;
use Zerotoprod\RatifyPlugins\EveryArgument\BeResultOf;
use Zerotoprod\RatifyPlugins\EveryArgument\BeWrittenAs;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgumentRule;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;
use Zerotoprod\RatifyPlugins\ForbiddenComment\ForbiddenComment;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecision;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;
use Zerotoprod\RatifyPlugins\Laravel\LoadedRelation\LoadedRelation;
use Zerotoprod\RatifyPlugins\Laravel\Responses\Responses;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;
use Zerotoprod\RatifyPlugins\OneCall\OneCallRule;
use Zerotoprod\RatifyPlugins\PhpStan\BuiltIn;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;
use Zerotoprod\RatifyPlugins\Pure\Pure;
use Zerotoprod\RatifyPlugins\Pure\PureRule;

pest()->extend(FixtureRuleTestCase::class);

// What a place and a call match, and what is refused as it would match nothing.

function places(): Places
{
    return new Places(FixtureRuleTestCase::root(), ['Acme\Fixture']);
}

/** @param  array<int|string, mixed>  $calls */
function forbiddenCall(array $calls): ForbiddenCallRule
{
    return new ForbiddenCallRule(FixtureRuleTestCase::createReflectionProvider(), places(), $calls, 'No.');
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
    'part of a segment' => ['Acme\*Client', 'Acme\MailClient', true],
    'the same name again' => ['Acme\<System>\<System>Client', 'Acme\Mail\MailClient', true],
    'another name instead' => ['Acme\<System>\<System>Client', 'Acme\Mail\PostClient', false],
    'letters outside ASCII' => ['Acme\<System>\Read', 'Acme\Größe\Read\Find', true],
    'no class' => ['Acme', '', false],
]);

it('matches a path by pattern, in which a name used again is the same', function (string $pattern, string $path, bool $isIn) {
    expect(places()->isIn(FixtureRuleTestCase::root()."/$path", $pattern))->toBe($isIn);
})->with([
    'the same name again' => ['app/<System>/<System>Client.php', 'app/Mail/MailClient.php', true],
    'another name instead' => ['app/<System>/<System>Client.php', 'app/Mail/PostClient.php', false],
    'a folder' => ['app/<System>/', 'app/Mail/MailClient.php', true],
]);

it('knows what is of the project', function () {
    expect(places()->isOfProject('\acme\fixture\Gone'))->toBeTrue()
        ->and(places()->isOfProject('Acme\Fixtures\Gone'))->toBeFalse();
});

it('keeps what it has matched for another rule', function () {
    $places = new Places('/root', ['Acme\Fixture', 'Acme\Other']);

    expect($places->isIn('Acme\Fixture\Values\Money', 'Acme\Fixture'))->toBeTrue()
        ->and($places->isIn('Acme\Fixture\Values\Money', 'Acme\Fixture'))->toBeTrue()
        ->and($places->isIn('Acme\Fixture\Values\Money', 'Acme\Other'))->toBeFalse()
        ->and($places->isIn('Acme\Fixture\Values\Money', 'Acme\Other'))->toBeFalse()
        ->and($places->isIn(null, 'Acme\Fixture'))->toBeFalse()
        ->and($places->isIn(['/root/app/a.php', '/root/other/a.php'], 'app/*.php'))->toBeTrue()
        ->and($places->isIn(['/root/app/b.php', '/root/other/b.php'], 'app/*.php'))->toBeTrue()
        ->and($places->isIn('/root/other/a.php', 'app/*.php'))->toBeFalse()
        ->and($places->isIn('/root/other/a.php', 'app/*.php'))->toBeFalse();
});

it('refuses ** when it is asked, not when the places are made', function () {
    $places = new Places('/root');

    expect(fn () => $places->isIn('/root/a/b.php', 'app/**'))->toThrow(InvalidArgumentException::class, 'A place has /root/app/**.')
        ->and(fn () => $places->isIn('/root/a/b.php', 'app/**'))->toThrow(InvalidArgumentException::class, 'A place has /root/app/**.');
});

it('normalizes the names of the project once', function () {
    $places = new Places('/root', ['Acme\Fixture', 'Acme\Other']);

    expect($places->isOfProject('\acme\fixture\Gone'))->toBeTrue()
        ->and($places->isOfProject('\acme\fixture\Gone'))->toBeTrue()
        ->and($places->isOfProject('Acme\Other\Gone'))->toBeTrue()
        ->and($places->isOfProject('Vendor\Gone'))->toBeFalse()
        ->and($places->isOfProject('Vendor\Gone'))->toBeFalse()
        ->and((new Places)->isOfProject('Acme\Fixture\Gone'))->toBeFalse();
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

it('refuses calls that would match nothing', function (array $calls, string $message) {
    /** @var array<int|string, mixed> $calls */
    expect(function () use ($calls) {
        $this->useRule(forbiddenCall($calls));
        $this->gatherAnalyserErrors([__DIR__.'/Fixtures/results.php']);
    })->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no class, trait or place' => [['Vendor\Gone' => ['send']], '`calls` has Vendor\Gone, which is no class'],
]);

it('refuses a position that is none', function () {
    $this->useRule(new EveryArgumentRule(FixtureRuleTestCase::createReflectionProvider(), places(), ['take' => 'first'], [new BeOfType(['int'])], 'No.'));
    $this->gatherAnalyserErrors([__DIR__.'/Fixtures/results.php']);
})->throws(InvalidArgumentException::class, "`calls` has 'first' where a position is");

it('takes what one of some calls returns', function () {
    $this->assertReportsMarkedLines(
        new EveryArgumentRule(FixtureRuleTestCase::createReflectionProvider(), places(), ['take' => 0], [new BeResultOf(['random_int'])], 'No.', ['value']),
        __DIR__.'/Fixtures/results.php',
    );
});

it('looks for what an argument names when the rule is made', function (Closure $build, string $message) {
    expect(fn () => new EveryArgumentRule(FixtureRuleTestCase::createReflectionProvider(), places(), ['take' => 0], [$build()], 'No.'))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    // @phpstan-ignore argument.type
    'an attribute' => [fn () => new BeFrom(['Acme'], attribute: 'Acme\Gone'), '`attribute` names Acme\Gone, which does not exist.'],
    'the class of a call' => [fn () => new BeResultOf(['Vendor\Gone' => ['send']]), '`calls` has Vendor\Gone'],
]);

it('refuses an argument that nothing could be', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no place' => [fn () => new BeFrom([]), 'BeFrom has no place'],
    'no call' => [fn () => new BeResultOf([]), 'BeResultOf has no call'],
    'no node' => [fn () => new BeWrittenAs([]), 'BeWrittenAs has no node'],
    'what is no node' => [fn () => new BeWrittenAs(['Array_']), 'BeWrittenAs names Array_, which is not a node.'],
    'no type' => [fn () => new BeOfType([]), 'BeOfType has no type'],
    'what is no type' => [fn () => new BeOfType(['array']), 'array is not a built-in type.'],
    'nothing to be' => [fn () => new EveryArgument(['take' => 0], [], 'No.', 'one'), 'one has nothing that its argument must be.'],
    'no type of a method' => [fn () => new AllowedType([], 'No.', 'one'), 'one allows no type.'],
    'no target' => [fn () => new AllowedType(['bool'], 'No.', 'one', targets: []), 'The targets of one are'],
    'no method' => [fn () => new AllowedType(['bool'], 'No.', 'one', methods: []), 'one checks no method.'],
    'only methods that are left out' => [fn () => new AllowedType(['bool'], 'No.', 'one', methods: ['!__construct']), 'one checks no method.'],
    'no forbidden type' => [fn () => new ForbiddenType([], 'No.', 'one'), 'one forbids no type.'],
]);

it('shows what an argument must be in the definition', function () {
    expect(json_encode([new BeResultOf(['trim']), new BeFrom(['Acme'], through: ['toArray'])]))
        ->toBe('[{"beResultOf":["trim"]},{"beFrom":{"places":["Acme"],"attribute":null,"through":["toArray"]}}]');
});

it('knows the built-in types', function () {
    expect(BuiltIn::is(new FloatType, 'float'))->toBeTrue()
        ->and(BuiltIn::is(new NullType, 'null'))->toBeTrue()
        ->and(BuiltIn::is(new VoidType, 'void'))->toBeTrue()
        ->and(BuiltIn::is(new BooleanType, 'bool'))->toBeTrue()
        ->and(BuiltIn::is(new IntegerType, 'int'))->toBeTrue()
        ->and(BuiltIn::is(new StringType, 'string'))->toBeTrue()
        ->and(BuiltIn::is(new BooleanType, 'array'))->toBeFalse();
});

it('takes code outside a class for one of its namespace', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $of = new ClassMatcher($ReflectionProvider, places(), new In('Acme\Fixture\Values'));

    $this->assertReportsMarkedLines(new PureRule($ReflectionProvider, new Reflection($ReflectionProvider), places(), $of, [], ['time']), __DIR__.'/Fixtures/outside.php');
});

it('counts the calls of classes alone, and those of a trait where it is used', function () {
    $this->assertReportsMarkedLines(
        new OneCallRule(FixtureRuleTestCase::createReflectionProvider(), places(), ['time'], 'Once.'),
        __DIR__.'/../OneCall/Fixtures/kinds.php',
    );
});

it('counts the calls of a trait that is in another file, and sees the loops around them there', function () {
    $folder = dirname(__DIR__).'/OneCall/Fixtures';
    require_once "$folder/spread-traits.php";
    require_once "$folder/spread.php";
    $this->useRule(new OneCallRule(FixtureRuleTestCase::createReflectionProvider(), places(), ['time'], 'Once.'));
    $errors = $this->gatherAnalyserErrors(["$folder/spread.php", "$folder/spread-traits.php"]);

    expect(array_map(fn ($Error): string => basename($Error->getFile()).": {$Error->getMessage()}", $errors))->toBe([
        'spread.php: Once. This call is in a loop, closure or constructor.',
        'spread.php: Once. This makes 2.',
    ])->and(array_map(fn ($Error): string => file("$folder/spread.php", FILE_IGNORE_NEW_LINES)[(int) $Error->getLine() - 1] ?? '', $errors))->each->toEndWith('// report');
});

it('refuses a rule that has no call', function (Closure $build) {
    expect($build)->toThrow(InvalidArgumentException::class, 'The `calls` of one have no call');
})->with([
    // @phpstan-ignore argument.type
    'a call' => [fn () => new ForbiddenCall([], 'No.', 'one')],
    'one that only takes calls out' => [fn () => new ForbiddenCall([Countable::class => ['!count']], 'No.', 'one')],
    // @phpstan-ignore argument.type
    'an argument' => [fn () => new EveryArgument([], new BeOfType(['int']), 'No.', 'one')],
    // @phpstan-ignore argument.type
    'one call' => [fn () => new OneCall([], 'No.', 'one', ['Acme'])],
]);

it('has ratify look for the places among what is impure', function () {
    $Pure = new Pure(new In('Acme\Fixture\Values'), mustNotUse: ['time', 'Acme\Fixture\Gone' => ['run'], 'Acme\Fixture\Later' => ['run']], mayMatchNothing: ['Acme\Fixture\Later']);

    expect(array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->places(), broughtBy([new PhpStan(['app'], 9), $Pure])->all(PhpStanRule::class)))->toBe([['Acme\Fixture\Gone']]);
});

it('matches no class that is not there', function () {
    $of = new ClassMatcher(FixtureRuleTestCase::createReflectionProvider(), places(), new UsingTrait(DataModel::class));

    expect($of->matches('Acme\Gone'))->toBeFalse();
});

it('refuses a selector that names a class from outside which is not there', function () {
    new ClassMatcher(FixtureRuleTestCase::createReflectionProvider(), places(), new AnyOf(new In('Vendor\Anything'), new UsingTrait('Vendor\Gone')));
})->throws(InvalidArgumentException::class, 'A selector names Vendor\Gone, which does not exist.');

it('leaves a selected name of the project to ratify', function () {
    $of = new ClassMatcher(FixtureRuleTestCase::createReflectionProvider(), places(), new Not(new AnyOf(new Named('Acme\Fixture\Gone'), new Extending('Vendor\*'), new Implementing(Countable::class))));

    expect($of->matches(stdClass::class))->toBeTrue();
});

it('passes on what may match nothing', function (Closure $preset) {
    $rules = broughtBy([new PhpStan(['app'], 9), $preset()])->all(PhpStanRule::class);

    expect($rules)->not->toBeEmpty()
        ->and(array_merge(...array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->places(), $rules)))->not->toContain('Acme\Fixture\Later');
})->with(function (): array {
    $in = ['Acme\Fixture\Later'];

    return [
        [fn () => new AllowedType(['bool'], 'No.', 'one', in: $in, mayMatchNothing: $in)],
        [fn () => new ForbiddenComment('/x/', 'No.', 'one', in: $in, mayMatchNothing: $in)],
        [fn () => new ForbiddenOperation(['+'], '/a/', 'No.', 'one', in: $in, mayMatchNothing: $in)],
        [fn () => new ForbiddenType(['string'], 'No.', 'one', in: $in, mayMatchNothing: $in)],
        [fn () => new ForbiddenDecision($in, mayMatchNothing: $in)],
        [fn () => new KnownKeys(new In('Acme\Fixture'), name: 'one', in: $in, mayMatchNothing: $in)],
        [fn () => new LoadedRelation(in: $in, mayMatchNothing: $in)],
        [fn () => new Responses($in, ['Acme'], mayMatchNothing: $in)],
    ];
});
