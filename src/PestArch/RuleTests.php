<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use WeakMap;
use Zerotoprod\Ratify\Checks;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Problem;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Requirement;
use Zerotoprod\Ratify\Subject;

/**
 * The tests of a definition: one for what is wrong with it, and one for each rule that Pest can check. Pest binds each closure to a test, so none may name `self`.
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

        $PestArch = $Ratify->tool(PestArch::class);

        foreach ($Ratify->rulesFor($PestArch) as $rule) {
            // Void, as an expectation that is returned is checked only after the test, which then passes.
            arch($rule, function () use ($Ratify, $PestArch, $rule): void {
                $Expectations = new Expectations($Ratify);
                $asked = RuleTests::asked($Ratify->checksForRule($PestArch, $rule));

                if ($asked === []) {
                    // Nothing is asked of a rule that selects nothing or is exempt. Say so, as Pest counts a test with no assertions as risky.
                    expect($asked)->toBeEmpty();
                }

                foreach ($asked as $expectations) {
                    foreach ($expectations as [$Expectation, $subjects, $files]) {
                        // Pest knows classes, so it would pass a file without one.
                        expect($files)->toBeEmpty(Expectations::listed('Pest cannot check a file that declares no class.', $files));

                        if ($subjects !== []) {
                            $Expectations->check($Expectation, array_values($subjects));
                        }
                    }
                }
            });
        }
    }

    /**
     * @return array<string, array<string, array{Expectation, array<string, Subject>, array<string, string>}>> by rule, then by expectation,
     *                                                                                                         each with the subjects that are
     *                                                                                                         held to it, and the files that
     *                                                                                                         have none, without what is exempt
     */
    public static function asked(Checks $Checks): array
    {
        $tests = [];

        foreach ($Checks->requirements as $Bound) {
            $expectation = self::key($Bound->Expectation);
            $tests[$Bound->rule][$expectation] ??= [$Bound->Expectation, [], []];
            $class = self::classOf($Bound);

            if ($class === null) {
                $tests[$Bound->rule][$expectation][2][$Bound->Subject->path] = $Bound->Subject->path;
            } else {
                $tests[$Bound->rule][$expectation][1][$class] = $Bound->Subject;
            }
        }

        return $tests;
    }

    /**
     * The JSON of an expectation, encoded once for each object. Expectation objects are immutable value objects, so what one is
     * does not change after its first encoding. Equal value objects are still encoded to the same string and grouped together.
     *
     * @throws \JsonException
     */
    private static function key(Expectation $Expectation): string
    {
        /** @var WeakMap<Expectation, string> $keys */
        static $keys = new WeakMap;

        return $keys[$Expectation] ??= json_encode($Expectation, JSON_THROW_ON_ERROR);
    }

    private static function classOf(Requirement $Bound): ?string
    {
        return $Bound->Subject->class;
    }
}
