<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\Storage\StoreCalls;

pest()->extend(FixtureRuleTestCase::class);

/**
 * @param  array{keyEnum?: string, begins?: array<string, list<string>>, facades?: list<string>, classes?: list<string>, accessors?: array<string, list<string>>, writers?: array<string, list<string>>}  $entry
 * @param  list<string>  $optional
 */
function storeCalls(array $entry, array $optional = []): StoreCalls
{
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();

    return new StoreCalls($ReflectionProvider, ['session' => $entry], $optional);
}

it('refuses an enum or a class that does not exist', function (array $entry, string $message) {
    expect(fn () => storeCalls($entry))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'an enum' => [['keyEnum' => 'Missing\Key'], 'Missing\Key is not an enum of strings.'],
    'what a query begins with' => [['begins' => ['Missing\Model' => ['query']]], 'The store session names Missing\Model'],
    'a facade' => [['facades' => ['Missing\Facade']], 'The store session names Missing\Facade'],
    'a class' => [['classes' => ['Missing\Store']], 'The store session names Missing\Store'],
    'what gives access' => [['accessors' => ['Missing\Request' => ['session']]], 'The store session names Missing\Request'],
    'what writes' => [['writers' => ['Missing\Redirect' => ['with*']]], 'The store session names Missing\Redirect'],
]);

it('lets a class of a package be missing', function () {
    expect(storeCalls(['writers' => ['Missing\Package' => ['flash']]], optional: ['Missing\Package'])->stores['session']->writers)->toBe(['Missing\Package' => ['flash']]);
});
