<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use JsonSerializable;
use Zerotoprod\Ratify\DisabledRule;
use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\NamesPlaces;
use Zerotoprod\Ratify\Ratify;

/** Text that no file of some folders has. For files that neither Pest nor PHPStan reads, such as Blade views, Twig or JavaScript. */
final readonly class ForbiddenText implements ArchTest, JsonSerializable, NamesPlaces
{
    /**
     * @param  string  $matching  a regular expression
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it
     * @param  list<string>  $in  the folders, from the root
     * @param  string  $files  the names of the files, as a glob
     * @param  list<string>  $except  the files and folders, from the root, that it is not about
     * @param  list<string>  $owners  the files and folders, from the root, that own what it forbids. None is accounted for, so one that changes nothing is not reported
     *
     * @throws InvalidArgumentException when there is no folder, or the matching is not a regular expression, which would match nothing
     */
    public function __construct(public string $matching, public string $instead, public string $name, public array $in, public string $files = '*.php', public array $except = [], public array $owners = [])
    {
        $in !== [] || throw new InvalidArgumentException("$name has no folder.");
        @preg_match($matching, '') !== false || throw new InvalidArgumentException("$name has $matching as its matching, which is not a regular expression.");
    }

    public function key(): string
    {
        return $this->name;
    }

    /** @return list<string> the folders, and what it is not about, that have to be there */
    public function places(): array
    {
        return array_values(array_unique([...$this->in, ...$this->except, ...$this->owners]));
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'matching' => $this->matching,
            'instead' => $this->instead,
            'name' => $this->name,
            'in' => $this->in,
            'files' => $this->files,
            // Only when it is used, so that a definition without it reads as it did.
            ...($this->except === [] ? [] : ['except' => new Exclusion($this->except)]),
            // Only when it is used, as an owner is not an exemption, so it is a plain list.
            ...($this->owners === [] ? [] : ['owners' => $this->owners]),
        ];
    }

    public function register(Ratify $Ratify): void
    {
        $folders = array_map(fn (string $folder): string => "$Ratify->root/$folder", $this->in);
        [$pattern, $message, $names, $rule] = [$this->matching, $this->instead, $this->files, $this->name];
        $PestArch = $Ratify->tool(PestArch::class);
        $ignored = $PestArch->offPaths($Ratify, $this->name);
        // Owners are ignored like excepted places, but never accounted for.
        $except = array_map(fn (string $place): string => "$Ratify->root/$place", [...$this->except, ...$this->owners]);
        // Each exemption and each excepted place must have a match under it, or it changes nothing.
        $accounted = [
            ...array_map(fn (DisabledRule $Off): array => ['why' => "The exemption of $this->name in $Off->path", 'path' => "$Ratify->root/$Off->path", 'mayChangeNothing' => $Off->mayChangeNothing], $PestArch->offRules($Ratify, $this->name)),
            ...array_map(fn (string $place): array => ['why' => "The except of $this->name in $place", 'path' => "$Ratify->root/$place", 'mayChangeNothing' => false], $this->except),
        ];

        $TextFiles = TextFiles::of($Ratify);

        test("$this->name: ".implode(' and ', $this->in).' has none of the text', function () use ($folders, $pattern, $message, $names, $rule, $ignored, $except, $accounted, $TextFiles): void {
            $offenders = [];
            $matching = [];

            foreach ($folders as $folder) {
                $files = 0;

                foreach ($TextFiles->in($folder, $names) as $File) {
                    $files++;

                    if (preg_match($pattern, $TextFiles->contents($File)) !== 1) {
                        continue;
                    }

                    $matching[] = $File->getPathname();
                    $isIgnored = array_any([...$ignored, ...$except], fn (string $path): bool => str_starts_with("{$File->getPathname()}/", "$path/"));

                    if (! $isIgnored) {
                        $offenders[] = $File->getRelativePathname();
                    }
                }

                expect($files)->toBeGreaterThan(0, "$folder has no files, so nothing is checked.");
            }

            $changing = array_map(
                fn (array $one): string => "$one[why] changes nothing: no file there has the text.",
                array_filter($accounted, fn (array $one): bool => ! $one['mayChangeNothing'] && ! array_any($matching, fn (string $file): bool => str_starts_with("$file/", "{$one['path']}/"))),
            );

            expect($offenders)->toBeEmpty(Expectations::listed($message, $offenders))
                ->and($changing)->toBeEmpty(Expectations::listed("$rule has an exemption or except that changes nothing.", $changing));
        });
    }
}
