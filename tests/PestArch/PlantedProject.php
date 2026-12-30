<?php

namespace Tests\PestArch;

use PHPUnit\Runner\CodeCoverage;
use RuntimeException;
use SebastianBergmann\CodeCoverage\Data\RawCodeCoverageData;
use SimpleXMLElement;
use Symfony\Component\Process\Process;
use Tests\Project;
use Zerotoprod\Ratify\CodeLivesIn;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\Ratify\Exempt;
use Zerotoprod\Ratify\Preset;

/**
 * Registers arch tests in a project that breaks them, and says how each ended. It takes a run of Pest, as a test that is registered
 * wrongly passes, and a folder outside this project, as Pest looks for calls nowhere in `tests`.
 */
final readonly class PlantedProject
{
    /**
     * @param  array<string, string>  $files  what is planted, by path. `src/` is the namespace `Acme\Planted`
     * @param  list<Contribution|Preset|Exempt|CodeLivesIn>  $define  the tools, what brings the arch tests, and what is asked
     * @param  string|null  $filter  what Pest is to select, as `--filter`
     * @return array<string, bool> whether each test passes, by its key or name
     *
     * @throws RuntimeException when Pest did not run them
     */
    public static function results(array $files, array $define, ?string $filter = null): array
    {
        $root = sys_get_temp_dir().'/planted-'.bin2hex(random_bytes(8));

        foreach ([...$files, 'define' => serialize($define)] as $path => $contents) {
            is_dir(dirname("$root/$path")) || mkdir(dirname("$root/$path"), recursive: true);
            file_put_contents("$root/$path", $contents);
        }

        try {
            $Process = new Process(
                [
                    PHP_BINARY, 'vendor/bin/pest', '--no-tia', "--log-junit=$root/results.xml",
                    ...($filter === null ? [] : ["--filter=$filter"]),
                    __DIR__.'/Fixtures/planted.php',
                ],
                Project::root(),
                ['PLANTED_PROJECT' => $root, 'PLANTED_COVERAGE' => self::isCovered() ? "$root/coverage" : ''],
                timeout: 120,
            );
            $Process->run();
            self::addCoverage("$root/coverage");
            $results = [];

            foreach (new SimpleXMLElement(@file_get_contents("$root/results.xml") ?: '<none/>')->xpath('//testcase') ?: [] as $testcase) {
                $results[explode(':', (string) $testcase['name'])[0]] = ! isset($testcase->failure) && ! isset($testcase->error);
            }
        } finally {
            new Process(['rm', '-rf', $root])->run();
        }

        return $results !== [] ? $results : throw new RuntimeException("Pest ran no arch test.\n{$Process->getOutput()}\n{$Process->getErrorOutput()}");
    }

    private static function isCovered(): bool
    {
        return extension_loaded('pcov') && CodeCoverage::instance()->isActive();
    }

    /** Adds the lines that the other process ran to the coverage of this test, as most of PestArch runs only there. */
    private static function addCoverage(string $file): void
    {
        if (self::isCovered() && is_file($file)) {
            /** @var array<non-empty-string, array<positive-int, int>> $lines */
            $lines = unserialize((string) file_get_contents($file));
            CodeCoverage::instance()->codeCoverage()->append(RawCodeCoverageData::fromLineCoverage($lines));
        }
    }
}
