<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Pest\Arch\Factories\ObjectDescriptionFactory;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Problem;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Requirement;
use Zerotoprod\Ratify\Subject;

/**
 * The tests of a definition: one for what is wrong with it, and one for each rule. Pest binds each closure to a test, so none may name `self`.
 *
 * @internal
 */
final readonly class RuleTests
{
    public static function register(Ratify $Ratify): void
    {
        it('has no problems in the definition', function () use ($Ratify) {
            $problems = array_map(fn (Problem $Problem): string => $Problem->message, $Ratify->problems());

            expect($problems)->toBeEmpty(Expectations::listed('Correct these in ratify.php, or in the folders that it names.', $problems));
        });

        $classes = [];

        foreach ($Ratify->Subjects->all() as $Subject) {
            if ($Subject->class !== null) {
                $classes[$Subject->class] = $Subject;
            }
        }

        // Pest passes a rule over a file it cannot load, without saying so.
        it('loads every class', function () use ($Ratify, $classes) {
            $unread = array_keys(array_filter($classes, fn (Subject $Subject): bool => ObjectDescriptionFactory::make("$Ratify->root/$Subject->path") === null));

            expect($unread)->toBeEmpty(Expectations::listed('Pest cannot read these, so no arch rule checks them.', $unread));
        });

        $Expectations = new Expectations($Ratify, array_keys($classes));

        foreach (self::asked($Ratify) as $rule => $asked) {
            // Void, as an expectation that is returned is checked only after the test, which then passes.
            arch($rule, function () use ($Expectations, $asked): void {
                foreach ($asked as [$Expectation, $classes, $files]) {
                    // Pest knows classes, so it would pass a file without one.
                    expect($files)->toBeEmpty(Expectations::listed('Pest cannot check a file that declares no class.', $files));

                    if ($classes !== []) {
                        $Expectations->check($Expectation, array_values($classes));
                    }
                }
            });
        }
    }

    /**
     * @return array<string, array<string, array{Expectation, array<string, string>, array<string, string>}>> by rule, then by expectation,
     *                                                                                                        each with the classes that are
     *                                                                                                        held to it, and the files that
     *                                                                                                        have none, without what is exempt
     */
    private static function asked(Ratify $Ratify): array
    {
        $tests = [];

        foreach ($Ratify->allChecksFor($Ratify->tool(PestArch::class))->requirements as $Bound) {
            $expectation = json_encode($Bound->Expectation, JSON_THROW_ON_ERROR);
            $tests[$Bound->rule][$expectation] ??= [$Bound->Expectation, [], []];
            $class = self::classOf($Bound);

            if ($class === null) {
                $tests[$Bound->rule][$expectation][2][$Bound->Subject->path] = $Bound->Subject->path;
            } else {
                $tests[$Bound->rule][$expectation][1][$class] = $class;
            }
        }

        return $tests;
    }

    private static function classOf(Requirement $Bound): ?string
    {
        return $Bound->Subject->class;
    }
}
