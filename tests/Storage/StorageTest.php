<?php

use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Traits\DataModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Signature;
use Zerotoprod\RatifyPlugins\Storage\QueryRule;
use Zerotoprod\RatifyPlugins\Storage\Storage;
use Zerotoprod\RatifyPlugins\Storage\StoreAccessRule;
use Zerotoprod\RatifyPlugins\Storage\StoreCalls;
use Zerotoprod\RatifyPlugins\Storage\StoreKeyRule;

pest()->extend(FixtureRuleTestCase::class);

/** @return array<string, array<string, mixed>> the stores that the plugin gives to the rules */
function storesOf(Storage $Storage): array
{
    $StoreCalls = $Storage->plugins()[0];
    assert($StoreCalls instanceof PhpStanService);

    /** @var array<string, array<string, mixed>> */
    return $StoreCalls->arguments['stores'];
}

/**
 * @param  array<string, list<string>>  $layers
 * @param  array{dataModel?: list<string>}  $classes
 * @param  array<string, list<string>>  $store
 * @param  list<string>  $forbiddenSyntax
 */
function queryRule(array $layers, array $classes, array $store, string $method = '__invoke', array $forbiddenSyntax = []): PlacedRule
{
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $Places = new Places($layers);
    $Boundaries = new Boundaries($ReflectionProvider, $Places, $classes);
    // @phpstan-ignore argument.type
    $StoreCalls = new StoreCalls($ReflectionProvider, ['database' => ['begins' => [Model::class => ['query']], 'readMethods' => ['*'], ...$store]]);

    return new PlacedRule($Places, new QueryRule($Boundaries, $Places, $StoreCalls, new Signature($Boundaries), 'database', $method, $forbiddenSyntax, []), in: array_keys(array_diff_key($layers, ['values' => 1])));
}

it('reports the marked lines and nothing else', function (string $rule, string $fixture) {
    $this->assertReportsMarkedLines($rule, __DIR__."/Fixtures/$fixture");
})->with([
    'a query that does more than query' => [QueryRule::class, 'QueryRule.php'],
    'the session reached outside its queries' => [StoreAccessRule::class, 'StoreAccessRule-session.php'],
    'the cache reached outside its queries' => [StoreAccessRule::class, 'StoreAccessRule-cache.php'],
    'a query of the session that does more than one call' => [QueryRule::class, 'QueryRule-session.php'],
    'a query of the cache that does more than one call' => [QueryRule::class, 'QueryRule-cache.php'],
    'a call that is not keyed by a case' => [StoreKeyRule::class, 'StoreKeyRule.php'],
    'a key in the queries alone of a store that says so' => [StoreKeyRule::class, 'StoreKeyRule-queries.php'],
]);

it('rewrites what has one rewrite', function () {
    $this->useRule(StoreKeyRule::class);
    $this->fix(__DIR__.'/Fixtures/StoreKeyRule-fix.php', __DIR__.'/Fixtures/StoreKeyRule-fix.php.fixed');
});

it('follows its options, and checks no types where nothing is a DataModel', function () {
    $this->assertReportsMarkedLines(queryRule(
        ['databaseRead' => ['Fixtures\QueryOptions\Read'], 'databaseWrite' => ['Fixtures\QueryOptions\Write'], 'values' => []],
        [],
        ['readReturns' => ['float'], 'writeReturns' => ['int'], 'forbiddenMethods' => ['Latest']],
        'handle',
    ), __DIR__.'/Fixtures/QueryRule-options.php');
});

it('lets a read return what readReturns lists, and nothing else', function () {
    $this->assertReportsMarkedLines(queryRule(
        ['databaseRead' => ['Fixtures\QueryReturns\Read'], 'databaseWrite' => []],
        ['dataModel' => [DataModel::class]],
        ['readReturns' => ['float', 'string']],
    ), __DIR__.'/Fixtures/QueryRule-returns.php');
});

it('lets a store without queries be reached anywhere', function () {
    $StoreCalls = new StoreCalls(FixtureRuleTestCase::createReflectionProvider(), ['cache' => ['functions' => ['cache']]]);
    $this->useRule(new StoreAccessRule(new Places(['cacheRead' => [], 'cacheWrite' => []]), $StoreCalls, 'cache'));

    expect($this->gatherAnalyserErrors([__DIR__.'/Fixtures/StoreAccessRule-cache.php']))->toBeEmpty();
});

it('refuses syntax that is not a node', function () {
    queryRule([], [], [], forbiddenSyntax: ['Ternary']);
})->throws(InvalidArgumentException::class, 'forbiddenSyntax names Ternary');

it('keeps what is known of a store that is given settings', function () {
    $known = storesOf(new Storage);
    $stores = storesOf(new Storage(stores: [
        'session' => ['keyEnum' => SessionKey::class, 'keysChecked' => 'queries', 'functions' => ['visit'], 'writers' => [Request::class => ['merge']]],
        'notes' => ['facades' => ['Notes']],
    ]));

    expect(array_keys($known))->toBe(['session', 'cache', 'database'])
        ->and($stores['cache'])->toBe($known['cache'])
        ->and($stores['notes'])->toBe(['facades' => ['Notes']])
        // A list is added to, for one class of several as well, and anything else is replaced.
        ->and($stores['session']['functions'])->toBe(['session', 'visit'])
        ->and($stores['session'])->toHaveKey('writers.'.Request::class, ['flash', 'flashOnly', 'flashExcept', 'flush', 'merge'])
        ->and($stores['session']['keysChecked'])->toBe('queries')
        ->and(array_diff_key($stores['session'], ['keyEnum' => 1, 'keysChecked' => 1, 'functions' => 1, 'writers' => 1]))
        ->toBe(array_diff_key($known['session'], ['functions' => 1, 'writers' => 1]));
});

it('has the rules of each store that an exemption may name, and none for what is off', function () {
    $PhpStanRules = array_filter(new Storage(stores: [
        'session' => ['keyEnum' => SessionKey::class],
        'cache' => ['keyEnum' => SessionKey::class, 'keysChecked' => 'queries'],
        'notes' => [],
    ])->plugins(), fn (object $Plugin): bool => $Plugin instanceof PhpStanRule);

    expect(array_map(fn (PhpStanRule $PhpStanRule): string => class_basename($PhpStanRule->key()).' '.implode(' ', array_filter($PhpStanRule->in ?? [], is_string(...))), array_values($PhpStanRules)))->toBe([
        'QueryRule:session sessionRead sessionWrite',
        'StoreAccessRule:session app',
        'StoreKeyRule:session ',
        'QueryRule:cache cacheRead cacheWrite',
        'StoreAccessRule:cache app',
        'StoreKeyRule:cache cacheRead cacheWrite',
        'QueryRule:database databaseRead databaseWrite',
    ]);
});

it('refuses what it does not know', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a setting' => [fn () => new Storage(stores: ['cache' => ['keysCheked' => 'queries']]), 'The store cache has an unknown keysCheked.'],
    'where keys are checked' => [fn () => new Storage(stores: ['cache' => ['keysChecked' => 'query']]), 'The keysChecked of the store cache is none of everywhere, queries.'],
]);
