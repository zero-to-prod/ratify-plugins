<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Symfony\Component\Finder\Finder;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\Leaf;

/** Text that no PHP file of a folder has. For files that neither Pest nor PHPStan reads, such as Blade views. */
final readonly class ForbiddenText implements ArchTest
{
    use Leaf;

    /**
     * @param  string  $name  what an exemption calls it
     * @param  string  $in  the folder, from the root
     * @param  string  $pattern  a regular expression
     * @param  string  $message  what to do instead
     *
     * @throws InvalidArgumentException when the pattern is not one, which would match nothing
     */
    public function __construct(public string $name, public string $in, public string $pattern, public string $message)
    {
        @preg_match($pattern, '') !== false || throw new InvalidArgumentException("$name has $pattern as its pattern, which is not a regular expression.");
    }

    public function key(): string
    {
        return $this->name;
    }

    public function register(Architecture $Architecture): void
    {
        $folder = "$Architecture->root/$this->in";
        $pattern = $this->pattern;
        $message = $this->message;
        $ignored = $Architecture->exempt($Architecture->plugin(PestArch::class))[$this->name] ?? [];

        test("$this->name: $this->in has none of the text", function () use ($folder, $pattern, $message, $ignored): void {
            $files = 0;
            $offenders = [];

            foreach (Finder::create()->files()->name('*.php')->in($folder) as $File) {
                $files++;
                $isIgnored = array_any($ignored, fn (string $path): bool => str_starts_with("{$File->getPathname()}/", "$path/"));

                if (! $isIgnored && preg_match($pattern, $File->getContents()) === 1) {
                    $offenders[] = $File->getRelativePathname();
                }
            }

            expect($files)->toBeGreaterThan(0, "$folder has no files, so nothing is checked.")
                ->and($offenders)->toBeEmpty(Expectations::listed($message, $offenders));
        });
    }
}
