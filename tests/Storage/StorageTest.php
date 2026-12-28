<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'the session reached outside its queries' => [['sessionAccess'], 'StoreAccessRule-session.php'],
    'the cache reached outside its queries' => [['cacheAccess'], 'StoreAccessRule-cache.php'],
    'a query of the session' => [['sessionQueries', 'sessionKeys'], 'QueryRule-session.php'],
    'a query of the cache' => [['cacheQueries', 'cacheKeys'], 'QueryRule-cache.php'],
    'a query of the database' => [['database'], 'QueryRule.php'],
    'a key of the session' => [['sessionKeys'], 'StoreKeyRule.php'],
    'a key of the cache' => [['cacheKeys'], 'StoreKeyRule-queries.php'],
]);

it('rewrites what has one rewrite', function () {
    $this->useRecipes('sessionKeys');
    $this->fix(__DIR__.'/Fixtures/StoreKeyRule-fix.php', __DIR__.'/Fixtures/StoreKeyRule-fix.php.fixed');
});
