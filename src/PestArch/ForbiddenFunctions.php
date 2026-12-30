<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use InvalidArgumentException;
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
        [$functions, $message] = [$this->functions, $this->instead];
        $ignored = $Ratify->tool(PestArch::class)->offPaths($Ratify, $this->name);

        test("$this->name: the project uses none of the functions", function () use ($Ratify, $functions, $message, $ignored): void {
            $offenders = new Dependencies($Ratify)->functions($functions, $ignored);

            expect($offenders)->toBeEmpty(Expectations::listed($message, $offenders));
        });
    }
}
