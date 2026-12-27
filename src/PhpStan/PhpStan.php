<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Tool;
use Zerotoprod\RatifyPlugins\Leaf;

/**
 * PHPStan, with our rules. phpstan.php includes what file() writes.
 *
 * It has a service for each check, with the options as the arguments of its constructor, one for the rule that places it, and one for each class that the checks share.
 */
final readonly class PhpStan implements OwnsRules, Tool
{
    use Leaf;

    /** The classes that have a role in Laravel. Those that a project gives to the role are added. */
    private const array classes = [
        'http' => [Http::class, PendingRequest::class, Factory::class],
        'persistence' => [Model::class, EloquentBuilder::class, QueryBuilder::class, Relation::class, ConnectionInterface::class],
    ];

    /**
     * @param  list<string>  $paths  from the root
     * @param  list<string>  $excludePaths  from the root, besides what is planted
     * @param  string  $identifierPrefix  what the identifiers of our rules begin with
     * @param  list<string>  $absentLayers  layers that rules ask for and the project does not have. A rule finds nothing in one, so any other that is missing is refused
     */
    public function __construct(
        private int $level,
        private array $paths,
        private array $excludePaths = [],
        private string $identifierPrefix = 'app',
        private array $absentLayers = [],
    ) {}

    public function key(): string
    {
        return 'phpstan';
    }

    public function settings(Architecture $Architecture): array
    {
        $services = [];

        foreach ($Architecture->PluginSet->read(PhpStanService::class) as $PhpStanService) {
            $services[self::basename($PhpStanService->class)] = $PhpStanService->arguments;
        }

        $given = self::given($Architecture);
        // Without its namespace, so that a rule that moves is not one that is gone and one that is new.
        $given['rules'] = array_combine(array_map(self::basename(...), array_keys($given['rules'])), $given['rules']);

        return ['level' => $this->level, 'paths' => $this->paths, 'excludePaths' => $this->excludePaths, 'identifierPrefix' => $this->identifierPrefix, 'absentLayers' => $this->absentLayers, ...$given, 'services' => $services];
    }

    public function reads(): array
    {
        return [PhpStanRule::class, PhpStanService::class, LayerRole::class, ClassRole::class];
    }

    public function exclusions(): array
    {
        return ['excludePaths', 'absentLayers'];
    }

    /** A rule that is on, one of its entries as `Rule:entry`, or an identifier of PHPStan's own. */
    public function owns(string $rule, Architecture $Architecture): bool
    {
        // Those that begin with `arch.` are PestArch's.
        return preg_match('/^(?!arch\.)[a-z]\w*(?:\.\w+)+$/', $rule) === 1
            || array_any($Architecture->PluginSet->read(PhpStanRule::class), fn (PhpStanRule $PhpStanRule): bool => in_array($rule, [$PhpStanRule->class, $PhpStanRule->key()], true));
    }

    /**
     * The settings as a file for PHPStan to include. PHPStan builds its container from a hash of its configuration files, and
     * does not see a change in what a PHP one requires, so the file is named for its contents.
     *
     * @param  bool  $exemptions  whether what is off somewhere is off
     *
     * @throws RuntimeException when it cannot be written
     */
    public function file(Architecture $Architecture, bool $exemptions = true): string
    {
        // JSON is valid neon.
        $json = json_encode($this->config($Architecture, $exemptions), JSON_THROW_ON_ERROR);
        $file = sys_get_temp_dir().'/architecture-'.substr(hash('sha256', $json), 0, 16).'.neon';

        if (! is_file($file)) {
            // Renamed into place, as another process may be reading it.
            $new = "$file.".bin2hex(random_bytes(4));
            file_put_contents($new, $json) !== false && rename($new, $file) || throw new RuntimeException("$file cannot be written.");
        }

        return $file;
    }

    /** @return array<string, mixed> */
    public function config(Architecture $Architecture, bool $exemptions = true): array
    {
        $absolute = fn (string $path): string => "$Architecture->root/$path";

        /** @var array<string, mixed> */
        return self::escaped([
            'parameters' => [
                'level' => $this->level,
                'paths' => array_map($absolute, $this->paths),
                'excludePaths' => array_map($absolute, [...array_map(fn (string $path): string => "$path/*", $Architecture->planted), ...$this->excludePaths]),
                'ignoreErrors' => $exemptions ? $this->ignoreErrors($Architecture) : [],
            ],
            'services' => [...$this->shared($Architecture), ...$this->rules($Architecture, $exemptions)],
        ]);
    }

    /** @return array<string, array<string, mixed>> the service of each check, and of the rule that places it. A rule is tagged with the class of its check, for tests */
    private function rules(Architecture $Architecture, bool $exemptions): array
    {
        $exempt = $exemptions ? $Architecture->exempt($this) : [];
        $services = [];

        foreach ($Architecture->PluginSet->read(PhpStanRule::class) as $index => $PhpStanRule) {
            $services["check$index"] = self::service($PhpStanRule->class, $PhpStanRule->options);
            $placed = self::service(PlacedRule::class, [
                'in' => $PhpStanRule->in,
                'except' => [...$PhpStanRule->except, ...$exempt[$PhpStanRule->class] ?? [], ...$PhpStanRule->entry === null ? [] : $exempt[$PhpStanRule->key()] ?? []],
                'identifier' => $PhpStanRule->identifier ?? $PhpStanRule->entry ?? lcfirst((string) preg_replace('/Rule$/', '', self::basename($PhpStanRule->class))),
                'prefix' => $this->identifierPrefix,
                'tip' => $PhpStanRule->tip,
            ]);
            $placed['arguments']['Check'] = "@check$index";
            $services["rule$index"] = [...$placed, 'tags' => ['phpstan.rules.rule', $PhpStanRule->class]];
        }

        return $services;
    }

    /** @return list<array<string, mixed>> the services that every rule may use, and those that the rules of one plugin share */
    private function shared(Architecture $Architecture): array
    {
        return [
            self::service(Places::class, ['layers' => $this->layers($Architecture), 'root' => $Architecture->root]),
            self::service(Boundaries::class, ['classes' => array_merge_recursive(self::classes, self::given($Architecture)['classes'])]),
            self::service(Signature::class, []),
            ...array_map(
                fn (PhpStanService $PhpStanService): array => self::service($PhpStanService->class, $PhpStanService->arguments),
                $Architecture->PluginSet->read(PhpStanService::class),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{class: string, arguments: array<array-key, mixed>}
     */
    private static function service(string $class, array $arguments): array
    {
        return ['class' => $class, 'arguments' => self::literal($arguments)];
    }

    /**
     * @return array<string, list<string>> the namespaces of each layer, by its name
     *
     * @throws InvalidArgumentException when a layer that the rules ask for is not there, as after its case is renamed, or one that is said to be absent is
     */
    private function layers(Architecture $Architecture): array
    {
        self::refuseMissing($Architecture);
        $layers = [];

        foreach ($Architecture->layers::cases() as $BackedEnum) {
            $layers[$BackedEnum->name] = [(string) $BackedEnum->value];
        }

        foreach (self::given($Architecture)['roles'] as $role => $cases) {
            $layers[$role] = array_map(fn (BackedEnum $BackedEnum): string => (string) $BackedEnum->value, $cases);
        }

        $asked = array_unique(array_merge([], ...array_map(fn (PhpStanRule $PhpStanRule): array => $PhpStanRule->layers(), $Architecture->PluginSet->read(PhpStanRule::class))));
        $wrong = array_filter($this->absentLayers, fn (string $layer): bool => isset($layers[$layer]) || ! in_array($layer, $asked, true));
        $wrong === [] || throw new InvalidArgumentException('absentLayers has what is there, or what no rule asks for: '.implode(', ', $wrong).'.');
        $missing = array_diff($asked, array_keys($layers), $this->absentLayers);
        // A rule is silent about a layer that has no folder.
        $missing === [] || throw new InvalidArgumentException('The PHPStan rules ask for layers that are neither a case nor a role: '.implode(', ', $missing).'. Name those that the project does not have in absentLayers.');

        return [...$layers, ...array_fill_keys($this->absentLayers, [])];
    }

    /** @throws InvalidArgumentException when a rule is about a namespace that has no folder or class in the project. layers() refuses a layer */
    private static function refuseMissing(Architecture $Architecture): void
    {
        $root = $Architecture->Shapes->namespace;

        foreach ($Architecture->PluginSet->read(PhpStanRule::class) as $PhpStanRule) {
            foreach ($PhpStanRule->mustExist as $place) {
                // Architecture refuses a case without a folder.
                if ($place instanceof BackedEnum || Places::isLayer($place)) {
                    continue;
                }

                // `**` is any number of folders, which is not looked for below what comes before it.
                $namespace = (string) preg_replace('/\\\\[^\\\\]*\*\*.*$/', '', trim($place, '\\'));

                str_starts_with("$namespace\\", "$root\\") && $Architecture->paths($namespace) !== []
                    || throw new InvalidArgumentException("{$PhpStanRule->key()} is about $place, which is neither a layer nor a folder or class of $root, so it would report nothing.");
            }
        }
    }

    /** @return list<array<string, string|bool>> */
    private function ignoreErrors(Architecture $Architecture): array
    {
        $ignored = [];

        foreach ($Architecture->exemptions as $Exemption) {
            foreach (array_filter($Exemption->rules, fn (string $rule): bool => $this->owns($rule, $Architecture) && self::isIdentifier($rule)) as $identifier) {
                // Not the folders that a <Name> finds, as PHPStan reports each path where there is nothing to ignore.
                foreach (array_merge([], ...array_map($Architecture->patterns(...), $Exemption->in)) as $pattern) {
                    $ignored[] = [
                        'identifier' => $identifier,
                        'path' => str_ends_with($pattern, '.php') ? $pattern : "$pattern/*",
                        ...$Exemption->mayBeUnused ? ['reportUnmatched' => false] : [],
                    ];
                }
            }
        }

        return $ignored;
    }

    /**
     * What it reads, as one array for each type. The entries of a class are together.
     *
     *
     * @return array{rules: array<string, array<string, mixed>>, roles: array<string, list<BackedEnum>>, classes: array<string, list<string>>}
     *
     * @throws InvalidArgumentException when two rules have one name, by which the JSON knows them
     */
    private static function given(Architecture $Architecture): array
    {
        $PluginSet = $Architecture->PluginSet;
        [$rules, $roles, $roleClasses] = [[], [], []];

        foreach ($PluginSet->read(PhpStanRule::class) as $PhpStanRule) {
            $rules[$PhpStanRule->class] = $PhpStanRule->entry === null
                ? $PhpStanRule->settings()
                : [...$rules[$PhpStanRule->class] ?? [], $PhpStanRule->entry => $PhpStanRule->settings()];
        }

        $classes = [];

        foreach (array_keys($rules) as $class) {
            $name = self::basename($class);
            isset($classes[$name]) && throw new InvalidArgumentException("$classes[$name] and $class are both named $name.");
            $classes[$name] = $class;
        }

        foreach ($PluginSet->read(LayerRole::class) as $LayerRole) {
            $roles[$LayerRole->name] = $LayerRole->layers;
        }

        foreach ($PluginSet->read(ClassRole::class) as $ClassRole) {
            $roleClasses[$ClassRole->name] = $ClassRole->classes;
        }

        return ['rules' => $rules, 'roles' => $roles, 'classes' => $roleClasses];
    }

    /** One of PHPStan's own has no namespace. */
    private static function isIdentifier(string $rule): bool
    {
        return ! str_contains($rule, '\\');
    }

    /** The name of a class without its namespace, by which the rules are known in the configuration. */
    public static function basename(string $class): string
    {
        return substr((string) strrchr("\\$class", '\\'), 1);
    }

    /**
     * Texts as an argument of a service has them, where one that begins with `@` otherwise names another service.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function literal(array $values): array
    {
        array_walk_recursive($values, function (mixed &$value): void {
            $value = is_string($value) && str_starts_with($value, '@') ? "@$value" : $value;
        });

        return $values;
    }

    /** Cases as the names of their layers, and `%` as neon has it, where it otherwise begins the name of a parameter. */
    private static function escaped(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::escaped(...), $value);
        }

        if ($value instanceof BackedEnum) {
            return $value->name;
        }

        return is_string($value) ? str_replace('%', '%%', $value) : $value;
    }
}
