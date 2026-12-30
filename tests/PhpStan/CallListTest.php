<?php

use Acme\Fixture\Http\Requests\OrderRequest;
use Acme\Fixture\Traits\DataModel;
use Acme\Fixture\Values\RevisionValue;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProviderStaticAccessor;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Matched;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

beforeEach(function () {
    // @phpstan-ignore phpstanApi.method
    ReflectionProviderStaticAccessor::registerInstance(FixtureRuleTestCase::createReflectionProvider());
});

/** @param  array<int|string, mixed>  $calls */
function callListOf(array $calls): CallList
{
    return new CallList(new Places(FixtureRuleTestCase::root(), ['Acme\Fixture']), $calls);
}

function emptyScope(): Scope
{
    $Scope = Mockery::mock(Scope::class);
    assert($Scope instanceof Scope);

    return $Scope;
}

function callOf(Expr\CallLike $Node, ?Scope $Scope = null): Call
{
    $Call = Call::of($Node, $Scope ?? emptyScope());

    if ($Call === null) {
        throw new RuntimeException('The node is no call.');
    }

    return $Call;
}

function scopeResolving(string $class): Scope
{
    $Scope = Mockery::mock(Scope::class);
    $Scope->shouldReceive('resolveName')->andReturn(new FullyQualified($class));
    assert($Scope instanceof Scope);

    return $Scope;
}

function scopeTyping(Type $Type): Scope
{
    $Scope = Mockery::mock(Scope::class);
    $Scope->shouldReceive('getType')->andReturn($Type);
    assert($Scope instanceof Scope);

    return $Scope;
}

function staticCallOn(string $class, string $method): Call
{
    return callOf(new StaticCall(new FullyQualified($class), $method), scopeResolving($class));
}

it('matches functions by name in any case, and keeps the first of names that differ in case', function () {
    $List = callListOf([
        0 => 'Lower',
        'Take' => 1,
        'take' => 2,
        'values' => 'values',
        'skip' => ['method'],
        1 => 123,
    ]);

    expect($List->match(callOf(new FuncCall(new Name('TRIM')))))->toBeNull()
        ->and($List->match(callOf(new FuncCall(new Name('LOWER')))))->toEqual(new Matched('LOWER()', null))
        ->and($List->match(callOf(new FuncCall(new Name('take')))))->toEqual(new Matched('take()', 1))
        ->and($List->match(callOf(new FuncCall(new Name('VALUES')))))->toEqual(new Matched('VALUES()', 'values'))
        ->and($List->match(callOf(new FuncCall(new Name('skip')))))->toBeNull();
});

it('refuses an invalid function position only when that call is matched', function () {
    $List = callListOf(['bad' => 'first']);

    expect($List->match(callOf(new FuncCall(new Name('other')))))->toBeNull();

    $List->match(callOf(new FuncCall(new Name('bad'))));
})->throws(InvalidArgumentException::class, "`calls` has 'first' where a position is");

it('does not match a function without a name', function () {
    $Scope = emptyScope();
    $make = Closure::bind(static fn (): Call => new Call(new FuncCall(new Name('trim')), null, null, $Scope), null, Call::class);

    expect(callListOf(['trim'])->match($make()))->toBeNull();
});

it('matches methods of a class, with wildcards, exclusions and positions', function () {
    $List = callListOf([
        OrderRequest::class => [
            'to*' => 'values',
            '*' => 0,
            '!withCookie' => null,
            '123' => null,
            0 => 'from',
            1 => 123,
        ],
    ]);

    $Call = staticCallOn(OrderRequest::class, 'toArray');

    expect($List->match($Call))->toEqual(new Matched(OrderRequest::class.'::toArray()', 'values'))
        ->and(callListOf([OrderRequest::class => ['from' => [1, 'values'], 0 => 'toArray']])->match(staticCallOn(OrderRequest::class, 'from')))
        ->toEqual(new Matched(OrderRequest::class.'::from()', [1, 'values']))
        ->and(callListOf([OrderRequest::class => [0 => 'from']])->match(staticCallOn(OrderRequest::class, 'from')))
        ->toEqual(new Matched(OrderRequest::class.'::from()', null));

    $Excluded = callListOf([OrderRequest::class => ['toArray' => 0, '!toArray' => null]]);
    expect($Excluded->match($Call))->toBeNull();

    $OnlyExcluded = callListOf([OrderRequest::class => ['!toArray']]);
    expect($OnlyExcluded->match($Call))->toBeNull();

    $ExcludedOtherClass = callListOf([Countable::class => ['!toArray']]);
    expect($ExcludedOtherClass->match($Call))->toBeNull();

    $NoMatch = callListOf([OrderRequest::class => ['unknown']]);
    expect($NoMatch->match($Call))->toBeNull();

    $NoCandidates = callListOf([OrderRequest::class => ['!other']]);
    expect($NoCandidates->match($Call))->toBeNull();
});

it('matches any class by a star', function () {
    $Call = staticCallOn(OrderRequest::class, 'toArray');

    expect(callListOf(['*' => ['toArray' => 1]])->match($Call))
        ->toEqual(new Matched(OrderRequest::class.'::toArray()', 1));
});

it('matches methods without a list of methods as nothing', function () {
    expect(callListOf(['trim'])->match(staticCallOn(OrderRequest::class, 'toArray')))->toBeNull();
});

it('refuses an invalid method position only when that call is matched', function () {
    $List = callListOf([OrderRequest::class => ['toArray' => 'first']]);

    expect($List->match(staticCallOn(OrderRequest::class, 'other')))->toBeNull();

    $List->match(staticCallOn(OrderRequest::class, 'toArray'));
})->throws(InvalidArgumentException::class, "`calls` has 'first' where a position is");

it('leaves new out of a star, and matches it by its constructor', function () {
    $Call = callOf(new New_(new FullyQualified(OrderRequest::class)), scopeResolving(OrderRequest::class));

    expect(callListOf([OrderRequest::class => ['*']])->match($Call))->toBeNull()
        ->and(callListOf([OrderRequest::class => ['*', '__construct' => 2]])->match($Call))->toEqual(new Matched('new '.OrderRequest::class, 2));
});

it('matches a method whose name is only known when the code runs', function () {
    $Call = callOf(
        new MethodCall(new Variable('object'), new Variable('method')),
        scopeTyping(new ObjectType(OrderRequest::class)),
    );

    expect(callListOf([OrderRequest::class => ['{dynamic}' => 0]])->match($Call))
        ->toEqual(new Matched(OrderRequest::class.'::{dynamic}()', 0));
});

it('matches a facade by its full name or its global alias', function (string $class, string $facade) {
    $Call = callOf(new StaticCall(new Name($class), 'table'), scopeResolving($class));

    expect(callListOf([$facade => ['table' => 1]])->match($Call))
        ->toEqual(new Matched("$class::table()", 1));
})->with([
    'its full name' => ['Illuminate\Support\Facades\DB', 'Illuminate\Support\Facades\DB'],
    'its alias' => ['DB', 'Illuminate\Support\Facades\DB'],
]);

it('matches a class in a place, and not one outside it', function () {
    $Call = staticCallOn(RevisionValue::class, 'first');

    expect(callListOf(['Acme\Fixture\Values' => ['first' => 0]])->match($Call))
        ->toEqual(new Matched(RevisionValue::class.'::first()', 0))
        ->and(callListOf(['Acme\Fixture\Other' => ['first' => 0]])->match($Call))->toBeNull();
});

it('matches a class that uses a trait, and not one that does not', function () {
    $Class = callListOf([DataModel::class => ['toArray' => 1]]);
    $TraitCall = staticCallOn(OrderRequest::class, 'toArray');

    expect($Class->match($TraitCall))->toEqual(new Matched(OrderRequest::class.'::toArray()', 1))
        ->and($Class->match($TraitCall))->toEqual(new Matched(OrderRequest::class.'::toArray()', 1))
        ->and(callListOf([DataModel::class => ['first' => 0]])->match(staticCallOn(RevisionValue::class, 'first')))->toBeNull();
});

it('matches a class or interface by its supertypes, and caches the answer', function () {
    $Class = callListOf([Countable::class => ['count' => 0]]);
    $Call = staticCallOn(ArrayObject::class, 'count');

    expect($Class->match($Call))->toEqual(new Matched(ArrayObject::class.'::count()', 0))
        ->and($Class->match($Call))->toEqual(new Matched(ArrayObject::class.'::count()', 0));

    $Not = callListOf([Countable::class => ['toArray' => 0]]);
    $NotCall = staticCallOn(OrderRequest::class, 'toArray');

    expect($Not->match($NotCall))->toBeNull()
        ->and($Not->match($NotCall))->toBeNull();
});

it('matches any class of a union type', function () {
    $Type = new UnionType([
        new ObjectType(OrderRequest::class),
        new ObjectType(RevisionValue::class),
    ]);
    $Call = callOf(new MethodCall(new Variable('object'), new Identifier('toArray')), scopeTyping($Type));

    expect(callListOf([OrderRequest::class => ['toArray' => 0]])->match($Call))
        ->toEqual(new Matched(OrderRequest::class.'::toArray()', 0))
        ->and(callListOf([RevisionValue::class => ['toArray' => 0]])->match($Call))
        ->toEqual(new Matched(RevisionValue::class.'::toArray()', 0));

    $Dynamic = callOf(new MethodCall(new Variable('object'), new Variable('method')), scopeTyping($Type));

    expect(callListOf([RevisionValue::class => ['{dynamic}' => 0]])->match($Dynamic))
        ->toEqual(new Matched(RevisionValue::class.'::{dynamic}()', 0));
});
