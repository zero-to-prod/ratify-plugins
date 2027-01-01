<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use InvalidArgumentException;
use JsonSerializable;
use RuntimeException;
use Zerotoprod\Ratify\DisabledRule;
use Zerotoprod\Ratify\EveryClass;
use Zerotoprod\Ratify\Exclusion;
use Zerotoprod\Ratify\LooksAt;
use Zerotoprod\Ratify\Name;
use Zerotoprod\Ratify\OwnsRules;
use Zerotoprod\Ratify\Paths;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\Ratify\Subject;

/**
 * PHPStan, with our rules. phpstan.php includes what file() writes.
 *
 * It has a service for each check, with the options as the arguments of its constructor, one for the rule that places it, and one for each class that the checks share.
 */
final readonly class PhpStan implements LooksAt, OwnsRules
{
    private Paths $Paths;

    /**
     * @param  list<string>  $paths  from the root
     * @param  int  $level  the level of PHPStan
     * @param  list<string>  $skipping  from the root, besides what is planted
     * @param  string  $identifierPrefix  what the identifiers of our rules begin with
     */
    public function __construct(
        private array $paths,
        private int $level,
        private array $skipping = [],
        private string $identifierPrefix = 'app',
    ) {
        $this->Paths = new Paths($this->paths, $this->skipping);
    }

    public function key(): string
    {
        return 'phpstan';
    }

    public function looksAt(string $path): bool
    {
        return $this->Paths->contains($path);
    }

    public function settings(Ratify $Ratify): array
    {
        return [
            'level' => $this->level, 'paths' => $this->paths, 'skipping' => new Exclusion($this->skipping),
            'identifierPrefix' => $this->identifierPrefix,
        ];
    }

    public function reads(): array
    {
        return [PhpStanRule::class, PhpStanService::class];
    }

    /** A rule that is on, one of its names as `Rule:name`, or an identifier of PHPStan's own. */
    public function owns(string $rule, Ratify $Ratify): bool
    {
        // Those that begin with `arch.` are PestArch's, and what a Rule of the definition is named is its own.
        return self::isIdentifier($rule) && preg_match('/^(?!arch\.)[a-z]\w*(?:\.\w+)+$/', $rule) === 1
            && ! array_any($Ratify->all(EveryClass::class), fn (EveryClass $Rule): bool => $Rule->name === $rule)
            || array_any($Ratify->all(PhpStanRule::class), fn (PhpStanRule $PhpStanRule): bool => in_array($rule, [$PhpStanRule->class, $PhpStanRule->key()], true));
    }

    /**
     * The settings as a file for PHPStan to include. PHPStan builds its container from a hash of its configuration files, and
     * does not see a change in what a PHP one requires, so the file is named for its contents.
     *
     * @param  bool  $exemptions  whether what is off somewhere is off
     *
     * @throws RuntimeException when it cannot be written
     */
    public function file(Ratify $Ratify, bool $exemptions = true): string
    {
        // JSON is valid neon.
        $json = json_encode($this->config($Ratify, $exemptions), JSON_THROW_ON_ERROR);
        $file = sys_get_temp_dir().'/ratify-'.substr(hash('sha256', $json), 0, 16).'.neon';

        if (! is_file($file)) {
            // Renamed into place, as another process may be reading it.
            $new = "$file.".bin2hex(random_bytes(4));
            file_put_contents($new, $json) !== false && rename($new, $file) || throw new RuntimeException("$file cannot be written.");
        }

        return $file;
    }

    /** @return array<string, mixed> */
    public function config(Ratify $Ratify, bool $exemptions = true): array
    {
        $absolute = fn (string $path): string => "$Ratify->root/$path";
        // A folder has what is in it left out, and a file is itself.
        $planted = array_map(fn (string $path): string => str_ends_with($path, '.php') ? $path : "$path/*", $Ratify->skippedPaths());

        /** @var array<string, mixed> */
        return self::escaped([
            'parameters' => [
                'level' => $this->level,
                'paths' => array_map($absolute, $this->paths),
                'excludePaths' => array_map($absolute, [...$planted, ...$this->skipping]),
                'ignoreErrors' => $exemptions ? $this->ignoreErrors($Ratify) : [],
            ],
            'services' => [...$this->shared($Ratify), ...$this->rules($Ratify, $exemptions)],
        ]);
    }

    /** @return array<array-key, array<string, mixed>> the service of each check, of the rule that places it, and of the objects that its options hold */
    private function rules(Ratify $Ratify, bool $exemptions): array
    {
        $exempt = [];
        $services = [];

        foreach ($exemptions ? $Ratify->disabledRulesFor($this) : [] as $Off) {
            $exempt[$Off->rule][] = "$Ratify->root/$Off->path";
        }

        self::assertNames($Ratify);

        foreach ($Ratify->all(PhpStanRule::class) as $index => $PhpStanRule) {
            $options = self::referred($PhpStanRule->options, "object{$index}_", $services);
            // Referred first, as the escaping would take a reference to a service for a text.
            $services["check$index"] = ['class' => $PhpStanRule->class, 'arguments' => $options];
            $placed = self::service(PlacedRule::class, [
                'in' => $PhpStanRule->in,
                'except' => [...$PhpStanRule->except, ...$exempt[$PhpStanRule->class] ?? [], ...$PhpStanRule->name === null ? [] : $exempt[$PhpStanRule->key()] ?? []],
                'identifier' => $PhpStanRule->identifier ?? $PhpStanRule->name ?? lcfirst((string) preg_replace('/Rule$/', '', self::basename($PhpStanRule->class))),
                'prefix' => $this->identifierPrefix,
                'tip' => $PhpStanRule->tip,
            ]);
            $placed['arguments']['Check'] = "@check$index";
            $services["rule$index"] = [...$placed, 'tags' => ['phpstan.rules.rule', $PhpStanRule->class]];
        }

        return $services;
    }

    /**
     * The options with each object as a reference to a service that makes it again. A selector is given as a ClassMatcher of it.
     * Every object has a service of its class, those inside others too, so that PHPStan sees when the code of one changes.
     *
     * @param  array<array-key, mixed>  $options
     * @param  array<array-key, array<string, mixed>>  $services
     * @return array<array-key, mixed>
     */
    private static function referred(array $options, string $prefix, array &$services): array
    {
        $referred = [];

        foreach ($options as $key => $value) {
            if (is_array($value)) {
                $referred[$key] = self::referred($value, "$prefix{$key}_", $services);
            } elseif (is_object($value) && ! $value instanceof BackedEnum) {
                $name = (string) preg_replace('/\W/', '_', "$prefix$key");
                self::nested($value, "{$name}_", $services);
                $services[$name] = self::stored($value);

                if ($value instanceof Selector) {
                    $services["{$name}_matcher"] = ['class' => ClassMatcher::class, 'arguments' => ['Selector' => "@$name"], 'autowired' => false];
                    $name = "{$name}_matcher";
                }

                $referred[$key] = "@$name";
            } else {
                $referred[$key] = is_string($value) && str_starts_with($value, '@') ? "@$value" : $value;
            }
        }

        return $referred;
    }

    /** @param  array<array-key, array<string, mixed>>  $services */
    private static function nested(object $Object, string $prefix, array &$services): void
    {
        $values = array_values((array) $Object);

        for ($index = 0; $index < count($values); $index++) {
            $value = $values[$index];

            if (is_array($value)) {
                array_push($values, ...array_values($value));
            } elseif ($value instanceof JsonSerializable) {
                $services["$prefix$index"] = self::stored($value);
                self::nested($value, "$prefix{$index}_", $services);
            }
        }
    }

    /** @return array{class: string, factory: array{string, string}, arguments: array{string}, autowired: false} */
    private static function stored(object $Object): array
    {
        return ['class' => $Object::class, 'factory' => [Stored::class, 'restore'], 'arguments' => [Stored::text($Object)], 'autowired' => false];
    }

    /** @return list<array<string, mixed>> the services that every rule may use, and those that the rules of one plugin share */
    private function shared(Ratify $Ratify): array
    {
        self::refuseUnknown($Ratify);

        return [
            self::service(Places::class, ['root' => $Ratify->root, 'namespaces' => array_keys($Ratify->Source->roots)]),
            self::service(Reflection::class, []),
            self::service(TokenCache::class, []),
            ...array_map(
                fn (PhpStanService $PhpStanService): array => self::service($PhpStanService->class, $PhpStanService->arguments),
                $Ratify->all(PhpStanService::class),
            ),
        ];
    }

    /** @throws InvalidArgumentException when two rules have one name, by which the JSON knows them */
    private static function assertNames(Ratify $Ratify): void
    {
        $classes = [];

        foreach ($Ratify->all(PhpStanRule::class) as $PhpStanRule) {
            $name = self::basename($PhpStanRule->class);
            isset($classes[$name]) && $classes[$name] !== $PhpStanRule->class && throw new InvalidArgumentException("$classes[$name] and $PhpStanRule->class are both named $name.");
            $classes[$name] = $PhpStanRule->class;
        }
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
     * So that PHPStan by itself refuses a rule that is about a namespace which is not there. Ratify reports the others.
     *
     * @throws InvalidArgumentException when a place is in a namespace of the project, and nothing has its name
     */
    private static function refuseUnknown(Ratify $Ratify): void
    {
        $roots = array_keys($Ratify->Source->roots);

        foreach ($Ratify->all(PhpStanRule::class) as $PhpStanRule) {
            foreach ($PhpStanRule->subjectPlaces() as $place) {
                if (! array_any($roots, fn (string $root): bool => str_starts_with("$place\\", "$root\\")) || $Ratify->pathsOf($place) !== []) {
                    continue;
                }

                // A class that shares a file has no path. This reads the project, and only when the place is probably wrong.
                array_any($Ratify->Subjects->all(), fn (Subject $Subject): bool => $Subject->class !== null && Ratify::nameMatches($place, $Subject->class))
                    || throw new InvalidArgumentException("{$PhpStanRule->key()} is about $place, and there is no such folder or class, so it would report nothing.");
            }
        }
    }

    /** @return list<array<string, string|bool>> */
    private function ignoreErrors(Ratify $Ratify): array
    {
        return array_values(array_map(fn (DisabledRule $Off): array => [
            'identifier' => $Off->rule,
            'path' => "$Ratify->root/$Off->path".(str_ends_with($Off->path, '.php') ? '' : '/*'),
            ...$Off->mayChangeNothing ? ['reportUnmatched' => false] : [],
        ], array_filter($Ratify->disabledRulesFor($this), fn (DisabledRule $Off): bool => self::isIdentifier($Off->rule))));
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

    /** Cases as their values, and `%` as neon has it, where it otherwise begins the name of a parameter. */
    private static function escaped(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::escaped(...), $value);
        }

        if ($value instanceof BackedEnum) {
            return Name::of($value);
        }

        return is_string($value) ? str_replace('%', '%%', $value) : $value;
    }
}
