<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Pest\Arch\Factories\ObjectDescriptionFactory;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Coverage;
use Zerotoprod\Ratify\Expectation;

/**
 * The tests of a definition: those of its folders, and those of its rules. Pest binds each closure to a test, so none may name `self`.
 *
 * @internal
 */
final readonly class RuleTests
{
    public static function register(Architecture $Architecture): void
    {
        $Shapes = $Architecture->Shapes;
        $Expectations = new Expectations($Shapes);

        it('has every folder accounted for', function () use ($Architecture, $Shapes) {
            $faults = Coverage::faults([...$Shapes->coverage(), ...$Architecture->coverage], $Shapes->classes);

            expect($faults)->toBeEmpty(Expectations::listed('Correct these, or what `shapes` and `coverage` say in architecture.php.', $faults));
        });

        // Pest passes a rule over a file it cannot load, without saying so.
        it('loads every class', function () use ($Shapes, $Expectations) {
            $without = [];

            foreach ($Shapes->written as $written => $shape) {
                foreach (array_keys($Expectations->folders($written)) as $folder) {
                    foreach (array_filter((array) ($shape['withoutClass'] ?? []), is_string(...)) as $file) {
                        $without[] = "$folder\\".str_replace('/', '\\', substr($file, 0, -strlen('.php')));
                    }
                }
            }

            $unread = array_filter(array_diff($Shapes->classes, $without), fn (string $class): bool => ObjectDescriptionFactory::make($Shapes->directory($class).'.php') === null);

            expect($unread)->toBeEmpty(Expectations::listed('Pest cannot read these, so no arch rule checks them.', $unread));
        });

        it('names only what is there', function () use ($Shapes, $Expectations) {
            $offenders = [];

            foreach ($Shapes->written as $written => $shape) {
                foreach ($shape['optional'] ?? false ? [] : $Expectations->folders($written) as $captures) {
                    foreach ($Expectations->missing($shape, $captures) as $name) {
                        $offenders["$written: $name"] = "$written: $name";
                    }
                }
            }

            expect($offenders)->toBeEmpty(Expectations::listed('Correct or remove these in `except` and `mayNotUse`.', $offenders));
        });

        foreach (self::asked($Architecture) as $name => $asked) {
            // Void, as an expectation that is returned is checked only after the test, which then passes.
            arch($name, function () use ($Expectations, $asked): void {
                // What is exempt, or not there, leaves a test that passes.
                if ($asked === []) {
                    expect($asked)->toBeEmpty();
                }

                foreach ($asked as [$Expectation, $classes]) {
                    $Expectations->check($Expectation, array_values($classes));
                }
            });
        }

        // Those of `shapes` may select nothing, and a folder without classes is for coverage to report.
        if ($Architecture->rules !== []) {
            it('has no rule that selects nothing', function () use ($Architecture) {
                $dead = $Architecture->resolution()->dead();

                expect($dead)->toBeEmpty(Expectations::listed('Correct what these select, or make them `optional`.', $dead));
            });
        }
    }

    /**
     * One test for each rule, and where it mentions `<Name>`s, one for each value that they have.
     *
     * @return array<string, array<string, array{Expectation, array<string, string>}>> by test, then by expectation, each with the classes
     *                                                                                 that are held to it, without what is exempt
     */
    private static function asked(Architecture $Architecture): array
    {
        $Shapes = $Architecture->Shapes;
        $bound = [];

        foreach ($Architecture->resolution()->bound() as $Bound) {
            $bound[$Bound->Rule->name][] = $Bound;
        }

        $tests = [];

        foreach ($Architecture->allRules() as $Rule) {
            if (! array_any($Rule->expect, Expectations::translates(...))) {
                continue;
            }

            $named = array_unique(array_merge(...array_map(fn (Expectation $Expectation): array => $Expectation->mentions(), $Rule->expect)));
            $its = [];

            foreach ($bound[$Rule->name] ?? [] as $Bound) {
                if (! Expectations::translates($Bound->Expectation)) {
                    continue;
                }

                $values = implode(', ', array_map(fn (string $name): string => "$name={$Bound->captures[$name]}", $named));
                $test = $Rule->name.($values === '' ? '' : " [$values]");
                $expectation = json_encode($Bound->Expectation, JSON_THROW_ON_ERROR);
                // Pest is given what the file is named for.
                $class = $Shapes->namespaceOf("$Architecture->root/{$Bound->Subject->path}");

                $its[$test][$expectation] ??= [$Bound->Expectation, []];
                $its[$test][$expectation][1][$class] = $class;
            }

            $tests += $its ?: [$Rule->name => []];
        }

        return $tests;
    }
}
