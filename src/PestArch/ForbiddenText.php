<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Zerotoprod\Ratify\Ratify;

/** Text that no file of some folders has. For files that neither Pest nor PHPStan reads, such as Blade views, Twig or JavaScript. */
final readonly class ForbiddenText implements ArchTest
{
    /**
     * @param  string  $matching  a regular expression
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it
     * @param  list<string>  $in  the folders, from the root
     * @param  string  $files  the names of the files, as a glob
     *
     * @throws InvalidArgumentException when there is no folder, or the matching is not a regular expression, which would match nothing
     */
    public function __construct(public string $matching, public string $instead, public string $name, public array $in, public string $files = '*.php')
    {
        $in !== [] || throw new InvalidArgumentException("$name has no folder.");
        @preg_match($matching, '') !== false || throw new InvalidArgumentException("$name has $matching as its matching, which is not a regular expression.");
    }

    public function key(): string
    {
        return $this->name;
    }

    public function register(Ratify $Ratify): void
    {
        $folders = array_map(fn (string $folder): string => "$Ratify->root/$folder", $this->in);
        [$pattern, $message, $names] = [$this->matching, $this->instead, $this->files];
        $ignored = $Ratify->tool(PestArch::class)->offPaths($Ratify, $this->name);

        $TextFiles = TextFiles::of($Ratify);

        test("$this->name: ".implode(' and ', $this->in).' has none of the text', function () use ($folders, $pattern, $message, $names, $ignored, $TextFiles): void {
            $offenders = [];

            foreach ($folders as $folder) {
                $files = 0;

                foreach ($TextFiles->in($folder, $names) as $File) {
                    $files++;
                    $isIgnored = array_any($ignored, fn (string $path): bool => str_starts_with("{$File->getPathname()}/", "$path/"));

                    if (! $isIgnored && preg_match($pattern, $TextFiles->contents($File)) === 1) {
                        $offenders[] = $File->getRelativePathname();
                    }
                }

                expect($files)->toBeGreaterThan(0, "$folder has no files, so nothing is checked.");
            }

            expect($offenders)->toBeEmpty(Expectations::listed($message, $offenders));
        });
    }
}
