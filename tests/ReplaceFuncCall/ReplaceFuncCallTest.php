<?php

use Rector\Exception\Configuration\InvalidConfigurationException;
use Tests\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRectorTestCase;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\Replacement;

pest()->extend(ReplaceFuncCallWithStaticCallRectorTestCase::class);

/* A fixture with one part is one the rule must leave alone. */
it('rewrites the fixture as expected', function (string $filePath) {
    $this->doTestFile($filePath);
})->with(fn (): Iterator => ReplaceFuncCallWithStaticCallRectorTestCase::fixtures());

it('refuses a configuration it does not know', function (array $configuration, string $message) {
    expect(fn () => $this->make(ReplaceFuncCallWithStaticCallRector::class)->configure($configuration))->toThrow(InvalidConfigurationException::class, $message);
})->with([
    'another option at the top' => [['replace' => []], 'Unknown: replace'],
    'what is no replacement' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [['function' => 'trim']]], 'Each replacement is a Replacement.'],
    'no such function' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [new Replacement('trym', stdClass::class, 'y')]], 'no function trym()'],
    'no such parameter' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [new Replacement('trim', stdClass::class, 'y', pass: ['text'])]], 'no parameter named: text'],
]);

it('shows what it replaces in the definition', function () {
    expect(json_encode(new Replacement('trim', stdClass::class, 'y', ['characters' => ' '])))
        ->toBe('{"function":"trim","class":"stdClass","method":"y","where":{"characters":" "},"pass":null}');
});
