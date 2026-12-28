<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgumentRule;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;
use Zerotoprod\RatifyPlugins\Laravel\Responses\Responses;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertRecipeReports(['responses', 'pageProps'], __DIR__."/Fixtures/$fixture");
})->with(['ResponseBodyRule.php', 'ResponseBodyRule-elsewhere.php', 'headers.php']);

it('checks no body without a place for its model, and no headers when told to', function () {
    $rules = fn (Responses $Responses): array => array_map(
        fn (PhpStanRule $PhpStanRule): string => $PhpStanRule->key(),
        broughtBy([new PhpStan(['app'], 9), $Responses])->all(PhpStanRule::class),
    );

    expect($rules(new Responses(in: ['routes/'], models: [])))->toBe([EveryArgumentRule::class.':responseHeaders', ForbiddenCallRule::class.':addedHeaders'])
        ->and($rules(new Responses(in: ['routes/'], models: ['Acme'], headers: false)))->toBe([EveryArgumentRule::class.':jsonBody', EveryArgumentRule::class.':responseBody']);
});
