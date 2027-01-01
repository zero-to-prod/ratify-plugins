<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
use Zerotoprod\Ratify\DisabledRule;
use Zerotoprod\Ratify\Ratify;

/** Functions that the code of the project does not use, by what Ratify has read. It takes the place of Pest's `security` preset, which reads the project again. */
final readonly class ForbiddenFunctions implements ArchTest
{
    /** Those of Pest's `security` preset. */
    public const array security = [
        'md5', 'sha1', 'uniqid', 'rand', 'mt_rand', 'tempnam', 'str_shuffle', 'shuffle', 'array_rand', 'eval', 'exec', 'shell_exec',
        'system', 'passthru', 'create_function', 'unserialize', 'extract', 'mb_parse_str', 'dl', 'assert',
    ];

    /**
     * @param  list<string>  $functions  as the code writes them. `eval`, `exit`, `die`, `print`, `isset`, `empty` and `clone` may be among them
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it
     *
     * @throws InvalidArgumentException when there is no function
     */
    public function __construct(public array $functions, public string $instead, public string $name)
    {
        $functions !== [] || throw new InvalidArgumentException("$name has no function.");
    }

    public function key(): string
    {
        return $this->name;
    }

    public function register(Ratify $Ratify): void
    {
        [$functions, $message, $rule] = [$this->functions, $this->instead, $this->name];
        $PestArch = $Ratify->tool(PestArch::class);
        $ignored = $PestArch->offPaths($Ratify, $this->name);
        $exemptions = $PestArch->offRules($Ratify, $this->name);

        test("$this->name: the project uses none of the functions", function () use ($Ratify, $functions, $message, $rule, $ignored, $exemptions): void {
            $Dependencies = new Dependencies($Ratify);
            $offenders = $Dependencies->functions($functions, $ignored);
            $sites = $Dependencies->sitesOf($functions);
            // An exemption of a place that no use of the functions is in changes nothing, unless it may change nothing.
            $changing = array_map(
                fn (DisabledRule $Off): string => "The exemption of $rule in $Off->path changes nothing: the project uses none of the functions there.",
                array_filter($exemptions, fn (DisabledRule $Off): bool => ! $Off->mayChangeNothing && ! array_any($sites, fn (array $site): bool => str_starts_with("{$site['path']}/", "$Ratify->root/$Off->path/"))),
            );

            expect($offenders)->toBeEmpty(Expectations::listed($message, $offenders))
                ->and($changing)->toBeEmpty(Expectations::listed("$rule has an exemption that changes nothing.", $changing));
        });
    }
}
