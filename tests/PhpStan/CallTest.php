<?php

use Zerotoprod\RatifyPlugins\PhpStan\Call;

test('a list of methods takes a star and an exception', function (string $method, bool $isListed) {
    expect(Call::names(['flash', 'with*', '!withCookie'], $method))->toBe($isListed);
})->with([
    ['flash', true],
    ['withstatus', true],
    ['withCookie', false],
    ['other', false],
]);
