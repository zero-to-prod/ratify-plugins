<?php

use Rector\Exception\Configuration\InvalidConfigurationException;
use Tests\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRectorTestCase;
use Zerotoprod\RatifyPlugins\ReplaceFuncCall\ReplaceFuncCallWithStaticCallRector;

pest()->extend(ReplaceFuncCallWithStaticCallRectorTestCase::class);

/* A fixture with one part is one the rule must leave alone. */
it('rewrites the fixture as expected', function (string $filePath) {
    $this->doTestFile($filePath);
})->with(fn (): Iterator => ReplaceFuncCallWithStaticCallRectorTestCase::fixtures());

it('refuses a configuration it does not know', function (array $configuration, string $message) {
    expect(fn () => $this->make(ReplaceFuncCallWithStaticCallRector::class)->configure($configuration))->toThrow(InvalidConfigurationException::class, $message);
})->with([
    'another option at the top' => [['replace' => []], 'Unknown: replace'],
    'nothing to replace with' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [['function' => 'trim']]], 'needs: class, method'],
    'a misspelled option' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [['function' => 'trim', 'class' => 'X', 'method' => 'y', 'were' => []]]], 'unknown options: were'],
    'no such function' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [['function' => 'trym', 'class' => 'X', 'method' => 'y']]], 'no function trym()'],
    'no such parameter' => [[ReplaceFuncCallWithStaticCallRector::REPLACEMENTS => [['function' => 'trim', 'class' => 'X', 'method' => 'y', 'pass' => ['text']]]], 'no parameter named: text'],
]);
