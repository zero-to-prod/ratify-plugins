<?php

use Zerotoprod\Ratify\Expectations\MayNotUse;
use Zerotoprod\Ratify\PluginSet;
use Zerotoprod\Ratify\Rule;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenTypeRule;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\Reveal\RevealRule;
use Zerotoprod\RatifyPlugins\SensitiveData\SensitiveData;

it('lets only what is sent have a string, and keeps secrets out of it', function () {
    $PluginSet = new PluginSet([new PestArch, new PhpStan(9, ['src']), new SensitiveData(
        names: '/token$/',
        message: 'Take a value.',
        secrets: [ArrayObject::class],
        sent: ['Acme\Planted\Pages'],
        alsoRevealedIn: [ArrayObject::class => ['Acme\Planted\Mail']],
    )]);
    $PhpStanRules = $PluginSet->read(PhpStanRule::class);
    $settings = array_combine(array_column($PhpStanRules, 'class'), array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->settings(), $PhpStanRules));

    expect($settings[ForbiddenTypeRule::class])->toMatchArray(['names' => '/token$/', 'in' => ['app'], 'except' => ['values', 'Acme\Planted\Pages']])
        ->and($settings[RevealRule::class])->toMatchArray(['allowedIn' => [ArrayObject::class => ['Acme\Planted\Mail']]])
        ->and(array_column($PluginSet->read(Rule::class), 'name'))->toBe(['sensitiveData'])
        ->and($PluginSet->read(Rule::class)[0]->expect)->toEqual([new MayNotUse([ArrayObject::class])]);
});
