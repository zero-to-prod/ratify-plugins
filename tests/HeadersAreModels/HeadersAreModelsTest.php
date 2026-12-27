<?php

use Zerotoprod\Ratify\PluginSet;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCallRule;
use Zerotoprod\RatifyPlugins\HeadersAreModels\HeadersAreModels;
use Zerotoprod\RatifyPlugins\ModelConstruction\ModelConstructionRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

it('forbids reading a header, and has the model built from all of them', function () {
    $PhpStanRules = new PluginSet([new PhpStan(9, ['src']), new HeadersAreModels(headers: 'Acme\Planted\Headers')])->read(PhpStanRule::class);
    $settings = array_combine(array_map(fn (PhpStanRule $PhpStanRule): string => $PhpStanRule->key(), $PhpStanRules), array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->settings(), $PhpStanRules));

    expect(array_keys($settings))->toBe([ForbiddenCallRule::class.':headerInput', ForbiddenCallRule::class.':namedHeaderInput', ModelConstructionRule::class.':headerModel'])
        // All of them may be read, which is how the model is built.
        ->and($settings[ForbiddenCallRule::class.':namedHeaderInput'])->toMatchArray(['minArguments' => 1, 'identifier' => 'headerInput'])
        ->and($settings[ModelConstructionRule::class.':headerModel'])->toMatchArray(['layer' => 'Acme\Planted\Headers', 'argument' => 'requestHeaders']);
});
