<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Pest\Arch\Support\Composer;
use PhpParser\Node\Expr\Clone_;
use PhpParser\Node\Expr\Empty_;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\Print_;
use ReflectionClass;
use ReflectionEnum;
use ReflectionFunction;
use Throwable;
use Zerotoprod\Ratify\Expectations\BeUsedOnlyBy;
use Zerotoprod\Ratify\Expectations\NotUse;
use Zerotoprod\Ratify\Expectations\UseOnly;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Subject;
use Zerotoprod\Ratify\UseIndex;
use Zerotoprod\Ratify\UseSite;

/**
 * Evaluates what code uses, directly over the index that Ratify built while reading the project.
 *
 * @internal
 */
final class Dependencies
{
    /** The language constructs that Pest counts as uses. */
    private const array expressions = [
        Clone_::class => true,
        Empty_::class => true,
        Eval_::class => true,
        Exit_::class => true,
        Isset_::class => true,
        Print_::class => true,
    ];

    /** The names that stand for a language construct rather than a user-defined symbol. */
    private const array expressionNames = [
        'clone' => true,
        'empty' => true,
        'eval' => true,
        'die' => true,
        'exit' => true,
        'include' => true,
        'include_once' => true,
        'require' => true,
        'require_once' => true,
        'isset' => true,
        'print' => true,
        'shell_exec' => true,
    ];

    /** @var array<string, bool> */
    private array $exists = [];

    /** @var array<string, bool> */
    private array $userDefined = [];

    /** @var array<string, list<UseSite>> */
    private array $userDefinedUses = [];

    private ?UseIndex $index = null;

    private ?UseIndex $scanned = null;

    public function __construct(private readonly Ratify $Ratify) {}

    /**
     * @param  list<Subject>  $subjects
     * @return list<string>
     */
    public function useOnly(UseOnly $Expectation, array $subjects): array
    {
        $offenders = [];

        foreach ($subjects as $Subject) {
            foreach ($this->userDefinedIn((string) $Subject->path) as $site) {
                if (strcasecmp($site->name, (string) $Subject->class) === 0) {
                    continue;
                }

                if (self::matchesAny($Expectation->values, $site->name)) {
                    continue;
                }

                $offenders[] = "$Subject->class uses $site->name at $site->path:$site->line";
            }
        }

        return $offenders;
    }

    /**
     * @param  list<Subject>  $subjects
     * @return list<string>
     */
    public function notUse(NotUse $Expectation, array $subjects): array
    {
        $offenders = [];

        foreach ($subjects as $Subject) {
            foreach ($this->index()->usesInFile((string) $Subject->path) as $site) {
                if (strcasecmp($site->name, (string) $Subject->class) === 0) {
                    continue;
                }

                // Its name first, as whether it is there may load it.
                if (! self::matchesAny($Expectation->values, $site->name) || ! $this->isUse($site, false)) {
                    continue;
                }

                $offenders[] = "$Subject->class uses $site->name at $site->path:$site->line";
            }
        }

        return $offenders;
    }

    /**
     * @param  list<Subject>  $subjects
     * @return list<string>
     */
    public function beUsedOnlyBy(BeUsedOnlyBy $Expectation, array $subjects): array
    {
        $targets = [];

        foreach ($subjects as $Subject) {
            if ($Subject->class !== null) {
                $targets[strtolower(ltrim($Subject->class, '\\'))] = $Subject->class;
            }
        }

        if ($targets === []) {
            return [];
        }

        $offenders = [];

        foreach ($this->scanned()->uses() as $site) {
            $target = $targets[strtolower(ltrim($site->name, '\\'))] ?? null;

            // Its name first, as whether it is there may load it.
            if ($target === null || ! $this->isUse($site, false)) {
                continue;
            }

            $consumer = $site->owner ?? $site->namespace ?? $site->path;

            if (strcasecmp(ltrim($consumer, '\\'), ltrim($target, '\\')) === 0) {
                continue;
            }

            if (self::matchesAny($Expectation->values, $consumer)) {
                continue;
            }

            $offenders[] = "$target is used by $consumer at $site->path:$site->line";
        }

        return $offenders;
    }

    /**
     * The uses of some functions and language constructs, wherever Pest looks for those of the project, that are not in an ignored path.
     *
     * @param  list<string>  $functions
     * @param  list<string>  $ignored  files and folders, as whole paths
     * @return list<string>
     */
    public function functions(array $functions, array $ignored): array
    {
        $offenders = [];

        foreach ($this->sitesOf($functions) as $site) {
            if (! array_any($ignored, fn (string $off): bool => str_starts_with("{$site['path']}/", "$off/"))) {
                $offenders[] = "{$site['name']} is used at {$site['written']}:{$site['line']}";
            }
        }

        return $offenders;
    }

    /**
     * The uses of some functions and language constructs, wherever Pest looks for those of the project.
     *
     * @param  list<string>  $functions
     * @return list<array{name: string, written: string, path: string, line: int}> where `path` is the whole path of the file, and `written` is the path as the project has it
     */
    public function sitesOf(array $functions): array
    {
        $names = array_flip($functions);
        $sites = [];

        foreach ($this->scanned()->uses() as $site) {
            if (isset($names[$site->name])) {
                $sites[] = [
                    'name' => $site->name,
                    'written' => $site->path,
                    'path' => str_starts_with($site->path, '/') ? $site->path : "{$this->Ratify->root}/$site->path",
                    'line' => $site->line,
                ];
            }
        }

        return $sites;
    }

    /** @return list<UseSite> */
    private function userDefinedIn(string $path): array
    {
        return $this->userDefinedUses[$path] ??= array_values(array_filter(
            $this->index()->usesInFile($path),
            fn (UseSite $site): bool => $this->isUse($site, true),
        ));
    }

    private function index(): UseIndex
    {
        return $this->index ??= $this->Ratify->useIndex();
    }

    private function scanned(): UseIndex
    {
        return $this->scanned ??= $this->Ratify->useIndex(array_map(
            strval(...),
            array_keys(Composer::userNamespacesWithDirectories()),
        ));
    }

    private function isUse(UseSite $site, bool $onlyUserDefined): bool
    {
        if ($site->node !== null) {
            if (! isset(self::expressions[$site->node])) {
                return false;
            }
        } elseif (! $this->exists($site->name)) {
            return false;
        }

        if ($onlyUserDefined && ! $this->isUserDefined($site->name)) {
            return false;
        }

        return ! self::isSameLayer($site->name, $site->namespace ?? '');
    }

    private function exists(string $name): bool
    {
        if (isset($this->exists[$name])) {
            return $this->exists[$name];
        }

        try {
            return $this->exists[$name] = (function_exists($name)
                || enum_exists($name)
                || class_exists($name)
                || interface_exists($name)
                || trait_exists($name));
        } catch (Throwable) {
            return $this->exists[$name] = false;
        }
    }

    private function isUserDefined(string $name): bool
    {
        if (isset(self::expressionNames[$name])) {
            return false;
        }

        if (isset($this->userDefined[$name])) {
            return $this->userDefined[$name];
        }

        return $this->userDefined[$name] = match (true) {
            function_exists($name) => (new ReflectionFunction($name))->isUserDefined(),
            enum_exists($name) => (new ReflectionEnum($name))->isUserDefined(),
            class_exists($name) => (new ReflectionClass($name))->isUserDefined(),
            interface_exists($name) => (new ReflectionClass($name))->isUserDefined(),
            default => true,
        };
    }

    private static function isSameLayer(string $use, string $namespace): bool
    {
        return in_array($use, ['self', 'static', 'parent'], true) || $namespace === $use;
    }

    /** @param  list<string>  $values */
    private static function matchesAny(array $values, string $symbol): bool
    {
        foreach ($values as $value) {
            if (Ratify::nameMatches($value, $symbol)) {
                return true;
            }
        }

        return false;
    }
}
