<?php

use Tests\PluginFolders;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

// The shared arguments of every plugin read as one sentence, and never in another order.

/** @return list<class-string> the classes whose constructors follow the grammar */
function orderedConstructors(): array
{
    return [...PluginFolders::classes(), ForbiddenFunctions::class, ForbiddenText::class, PhpStanRule::class];
}

it('keeps the shared arguments in the order of the grammar', function (string $class) {
    if (! class_exists($class)) {
        throw new InvalidArgumentException("There is no class $class.");
    }

    $constructor = new ReflectionClass($class)->getConstructor();
    $parameters = $constructor === null ? [] : array_map(fn (ReflectionParameter $parameter): string => $parameter->getName(), $constructor->getParameters());

    // The places are the subject of a few rules, and come first.
    if (($parameters[0] ?? null) === 'in') {
        array_shift($parameters);
    }

    $shared = ['must', 'instead', 'name', 'in', 'except', 'owners', 'mayMatchNothing'];
    $expected = array_values(array_filter($shared, fn (string $name): bool => in_array($name, $parameters, true)));
    $actual = array_values(array_filter($parameters, fn (string $name): bool => in_array($name, $shared, true)));

    expect($actual)->toBe($expected);
})->with(fn (): array => array_map(fn (string $class): array => [$class], orderedConstructors()));
