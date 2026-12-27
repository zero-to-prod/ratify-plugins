<?php

namespace Tests\PhpStan;

use Tests\PhpStan\Fixtures\OtherLayer;
use Tests\PhpStan\Fixtures\PlantedNames;
use Tests\PhpStan\Fixtures\PlantedRule;
use Tests\Project;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PhpStan\LayerRole;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanService;

/** Builds PHPStan with a rule that only the tests of the tool have. */
class PlantedRuleTestCase extends BoundaryRuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        $Ratify = new Ratify(
            dirname(__DIR__, 2),
            [
                new Exempt('tests/PhpStan/Fixtures/Off', from: PlantedRule::class.':trim', because: 'A test.'),
                new PhpStan(level: 0, paths: ['tests/PhpStan/Fixtures'], layers: Layer::class),
                new LayerRole('calls', [Layer::callsRead, Layer::callsWrite]),
                // Neon gives `@` and `%` a meaning of their own.
                ...array_map(fn (string $name): PhpStanRule => new PhpStanRule(
                    PlantedRule::class,
                    ['message' => '@100% <Name>::class', 'layers' => [Layer::rules, Layer::values, OtherLayer::rules], 'name' => $name],
                    entry: $name,
                    identifier: 'planted',
                    tip: 'Do not.',
                ), ['strlen', 'trim']),
                new PhpStanService(PlantedNames::class, ['names' => ['strlen', 'trim']]),
            ],
            ['Acme\Fixture' => 'tests/Project/app'],
        );

        return [Project::root().'/vendor/larastan/larastan/extension.neon', $Ratify->tool(PhpStan::class)->file($Ratify)];
    }
}
