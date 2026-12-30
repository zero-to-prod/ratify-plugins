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
    private array $filtered = [];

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
            foreach ($this->filtered((string) $Subject->path, true) as $site) {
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
            foreach ($this->filtered((string) $Subject->path, false) as $site) {
                if (strcasecmp($site->name, (string) $Subject->class) === 0) {
                    continue;
                }

                if (! self::matchesAny($Expectation->values, $site->name)) {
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
            if (! $this->isUse($site, false)) {
                continue;
            }

            $target = $targets[strtolower(ltrim($site->name, '\\'))] ?? null;

            if ($target === null) {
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

    /** @return list<UseSite> */
    private function filtered(string $path, bool $onlyUserDefined): array
    {
        $key = ($onlyUserDefined ? '1' : '0')."\0".$path;

        if (isset($this->filtered[$key])) {
            return $this->filtered[$key];
        }

        $index = $this->index ??= $this->Ratify->useIndex();
        $sites = [];

        foreach ($index->usesInFile($path) as $site) {
            if ($this->isUse($site, $onlyUserDefined)) {
                $sites[] = $site;
            }
        }

        return $this->filtered[$key] = $sites;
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

        try {
            return $this->userDefined[$name] = match (true) {
                function_exists($name) => (new ReflectionFunction($name))->isUserDefined(),
                enum_exists($name) => (new ReflectionEnum($name))->isUserDefined(),
                class_exists($name) => (new ReflectionClass($name))->isUserDefined(),
                interface_exists($name) => (new ReflectionClass($name))->isUserDefined(),
                default => true,
            };
        } catch (Throwable) {
            return $this->userDefined[$name] = false;
        }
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
