<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Symfony\Component\Finder\Finder;
use Zerotoprod\Ratify\Ratify;

/** Text that no file of some folders has. For files that neither Pest nor PHPStan reads, such as Blade views, Twig or JavaScript. */
final readonly class ForbiddenText implements ArchTest
{
    /**
     * @param  string  $name  what an exemption calls it
     * @param  list<string>  $in  the folders, from the root
     * @param  string  $pattern  a regular expression
     * @param  string  $message  what to do instead
     * @param  string  $files  the names of the files, as a glob
     *
     * @throws InvalidArgumentException when there is no folder, or the pattern is not one, which would match nothing
     */
    public function __construct(public string $name, public array $in, public string $pattern, public string $message, public string $files = '*.php')
    {
        $in !== [] || throw new InvalidArgumentException("$name has no folder.");
        @preg_match($pattern, '') !== false || throw new InvalidArgumentException("$name has $pattern as its pattern, which is not a regular expression.");
    }

    public function key(): string
    {
        return $this->name;
    }

    public function register(Ratify $Ratify): void
    {
        $folders = array_map(fn (string $folder): string => "$Ratify->root/$folder", $this->in);
        [$pattern, $message, $names] = [$this->pattern, $this->message, $this->files];
        $ignored = $Ratify->tool(PestArch::class)->offPaths($Ratify, $this->name);

        test("$this->name: ".implode(' and ', $this->in).' has none of the text', function () use ($folders, $pattern, $message, $names, $ignored): void {
            $offenders = [];

            foreach ($folders as $folder) {
                $files = 0;

                foreach (Finder::create()->files()->name($names)->in($folder) as $File) {
                    $files++;
                    $isIgnored = array_any($ignored, fn (string $path): bool => str_starts_with("{$File->getPathname()}/", "$path/"));

                    if (! $isIgnored && preg_match($pattern, $File->getContents()) === 1) {
                        $offenders[] = $File->getRelativePathname();
                    }
                }

                expect($files)->toBeGreaterThan(0, "$folder has no files, so nothing is checked.");
            }

            expect($offenders)->toBeEmpty(Expectations::listed($message, $offenders));
        });
    }
}
