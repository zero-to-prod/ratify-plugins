<?php

namespace Zerotoprod\RatifyPlugins\ConfigIsInjected;

use BackedEnum;
use Illuminate\Support\Facades\Config;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenFunctions;
use Zerotoprod\RatifyPlugins\PestArch\ForbiddenText;

/** Configuration is read in one place, and everything else is given what it needs. That includes the views, and what the configuration itself reads. */
final readonly class ConfigIsInjected implements Plugin
{
    /** What an exemption calls the arch test for `env()`. */
    public const string env = 'arch.env';

    /** What an exemption calls the test of the views. */
    public const string views = 'arch.configInViews';

    /** What reads configuration: the function, the facade, a class of Laravel's, or the container. PHPStan does not read Blade, so this is found in the source. */
    private const string pattern = '/\bconfig\s*+\(|\bConfig::|\bFacades\\\\Config\b|\bIlluminate\\\\(?:\w++\\\\)*?Config\\\\'
        .'|(?:\[|\b(?:app|make|resolve)\()\s*+([\'"])config\1/';

    /**
     * @param  list<BackedEnum|string>  $except  what may read configuration, as folders, namespaces or classes
     * @param  string  $views  the folder of the views, from the root
     * @param  string  $instead  what to do instead
     */
    public function __construct(private array $except, private string $views, private string $instead = 'Inject what is needed.') {}

    public function plugins(): array
    {
        return [
            new ForbiddenCode(
                'config',
                message: "Configuration is read here. $this->instead",
                classes: [Config::class, 'Config', 'Illuminate\Config', 'Illuminate\Contracts\Config', 'Illuminate\Container\Attributes\Config'],
                functions: ['config'],
                services: ['config'],
                except: $this->except,
            ),
            new ForbiddenText(self::views, in: $this->views, pattern: self::pattern, message: $this->instead),
            new ForbiddenFunctions(self::env, ['env']),
        ];
    }
}
