<?php

use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Routes\Api;
use Acme\Fixture\Routes\Web;
use Monolog\Level;
use Zerotoprod\RatifyPlugins\PhpStan\EnumCases;

it('refuses an enum it cannot use', function (string $enum, ?string $method, string $message) {
    expect(fn () => new EnumCases([$enum => $method]))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'that does not exist' => ['Acme\Fixture\Routes\Wep', null, 'Acme\Fixture\Routes\Wep is not an enum of strings'],
    'that is a class' => [EnumCases::class, null, 'not an enum of strings'],
    'of integers' => [Level::class, null, 'not an enum of strings'],
    'without cases' => [RoundingMode::class, null, 'not an enum of strings'],
    'without the method' => [Api::class, 'url', 'Api::url() does not exist'],
    'whose method needs an argument' => [Web::class, 'from', 'needs an argument'],
]);

it('finds the one case with a text', function (array $enums, string $text, bool $isFound) {
    expect(new EnumCases($enums)->expressionOf($text) !== null)->toBe($isFound);
})->with([
    'of its value' => [[SessionKey::class => null], SessionKey::errors->value, true],
    'of its method' => [[Api::class => 'uri'], '/api/orders', true],
    'of its value, where its method gives the texts' => [[Api::class => 'uri'], '/orders', false],
    'of one of two enums' => [[Web::class => null, Api::class => null], '/orders', true],
    'of none' => [[SessionKey::class => null], 'other', false],
]);
