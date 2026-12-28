<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'a path that is requested' => [['routes'], 'requestPath.php'],
    'a pattern that a request is matched with' => [['routes'], 'requestPattern.php'],
    'a path that is registered' => [['routes'], 'routePath.php'],
    'a body' => [['responses', 'pageProps'], 'body.php'],
    'the props of a page' => [['responses', 'pageProps'], 'page.php'],
    'what is stored in the session' => [['sessionValues', 'sessionKeys'], 'session.php'],
]);

it('rewrites a text that is a case', function (string $fixture) {
    $this->useRecipes('routes');
    $this->fix(__DIR__."/Fixtures/$fixture", __DIR__."/Fixtures/$fixture.fixed");
})->with(['requestPath-fix.php', 'routePath-fix.php']);
