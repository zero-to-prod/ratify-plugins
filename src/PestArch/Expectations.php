<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Closure;
use InvalidArgumentException;
use WeakMap;
use Zerotoprod\Ratify\Expectation;
use Zerotoprod\Ratify\Expectations as Expected;
use Zerotoprod\Ratify\Kind;
use Zerotoprod\Ratify\Ratify;
use Zerotoprod\Ratify\Subject;

/**
 * What a rule expects, in the terms of Pest's arch tests.
 *
 * @internal
 */
final readonly class Expectations
{
    /** The expectations that are checked directly, without Pest's arch layer. */
    private const array direct = [
        Expected\BeOfKind::class => true,
        Expected\BeFinal::class => true,
        Expected\BeReadonly::class => true,
        Expected\Extend::class => true,
        Expected\ExtendNothing::class => true,
        Expected\Implement::class => true,
        Expected\UseTraits::class => true,
        Expected\HaveAttributes::class => true,
        Expected\NotHaveAttributes::class => true,
        Expected\HavePrefix::class => true,
        Expected\HaveFolderPrefix::class => true,
        Expected\HaveSuffix::class => true,
        Expected\NotHaveSuffix::class => true,
        Expected\BeInvokable::class => true,
        Expected\HaveNoConstructor::class => true,
        Expected\HaveMethods::class => true,
        Expected\HaveNoPublicMethodsBesides::class => true,
        Expected\HaveReturnType::class => true,
        Expected\NotBeOfKind::class => true,
        Expected\NotExtend::class => true,
        Expected\NotImplement::class => true,
        Expected\UseOnly::class => true,
        Expected\NotUse::class => true,
        Expected\BeUsedOnlyBy::class => true,
    ];

    private Dependencies $Dependencies;

    public function __construct(Ratify $Ratify)
    {
        /** @var WeakMap<Ratify, Dependencies> $dependencies */
        static $dependencies = new WeakMap;

        $this->Dependencies = $dependencies[$Ratify] ??= new Dependencies($Ratify);
    }

    public static function translates(Expectation $Expectation): bool
    {
        return isset(self::direct[$Expectation::class]);
    }

    /**
     * Holds the subjects to it, in the test that is running.
     *
     * @param  list<Subject>  $subjects
     */
    public function check(Expectation $Expectation, array $subjects): void
    {
        if (isset(self::direct[$Expectation::class])) {
            $this->checkDirect($Expectation, $subjects);

            return;
        }

        throw new InvalidArgumentException('Pest does not check '.$Expectation::class.'.');
    }

    /** @param  list<Subject>  $subjects */
    private function checkDirect(Expectation $Expectation, array $subjects): void
    {
        if ($Expectation instanceof Expected\UseOnly || $Expectation instanceof Expected\NotUse || $Expectation instanceof Expected\BeUsedOnlyBy) {
            $offenders = match (true) {
                $Expectation instanceof Expected\UseOnly => $this->Dependencies->useOnly($Expectation, $subjects),
                $Expectation instanceof Expected\NotUse => $this->Dependencies->notUse($Expectation, $subjects),
                $Expectation instanceof Expected\BeUsedOnlyBy => $this->Dependencies->beUsedOnlyBy($Expectation, $subjects),
            };

            expect($offenders)->toBeEmpty(self::listed(ucfirst($Expectation->describe()).'.', $offenders));

            return;
        }

        $offenders = [];

        foreach ($subjects as $Subject) {
            array_push($offenders, ...match (true) {
                $Expectation instanceof Expected\BeOfKind => self::beOfKind($Expectation, $Subject),
                $Expectation instanceof Expected\BeFinal => self::is($Subject->kind === Kind::Class_ && $Subject->isFinal(), $Subject),
                $Expectation instanceof Expected\BeReadonly => self::is($Subject->kind === Kind::Class_ && $Subject->isReadonly(), $Subject),
                $Expectation instanceof Expected\Extend => self::extend($Expectation, $Subject),
                $Expectation instanceof Expected\ExtendNothing => self::extendNothing($Subject),
                $Expectation instanceof Expected\Implement => self::named(
                    $Expectation->values,
                    self::interfacesSet($Subject),
                    fn (string $missing): string => "$Subject->class does not implement $missing",
                    $Subject,
                    'implement',
                ),
                $Expectation instanceof Expected\UseTraits => self::named(
                    $Expectation->values,
                    self::traitsSet($Subject),
                    fn (string $missing): string => "$Subject->class does not use $missing",
                    $Subject,
                    'use',
                ),
                $Expectation instanceof Expected\HaveAttributes => self::haveAttributes($Expectation, $Subject),
                $Expectation instanceof Expected\NotHaveAttributes => self::notHaveAttributes($Expectation, $Subject),
                $Expectation instanceof Expected\HavePrefix => self::is(str_starts_with(self::shortName((string) $Subject->class), $Expectation->value), $Subject),
                $Expectation instanceof Expected\HaveFolderPrefix => self::is($Expectation->matches((string) $Subject->class), $Subject),
                $Expectation instanceof Expected\HaveSuffix => self::is(str_ends_with((string) $Subject->class, $Expectation->value), $Subject),
                $Expectation instanceof Expected\NotHaveSuffix => self::notHaveSuffix($Expectation, $Subject),
                $Expectation instanceof Expected\BeInvokable => self::beInvokable($Subject),
                $Expectation instanceof Expected\HaveNoConstructor => self::haveNoConstructor($Subject),
                $Expectation instanceof Expected\HaveMethods => self::haveMethods($Expectation, $Subject),
                $Expectation instanceof Expected\HaveNoPublicMethodsBesides => self::haveNoPublicMethodsBesides($Expectation, $Subject),
                $Expectation instanceof Expected\HaveReturnType => self::haveReturnType($Expectation, $Subject),
                $Expectation instanceof Expected\NotBeOfKind => self::notBeOfKind($Expectation, $Subject),
                $Expectation instanceof Expected\NotExtend => self::notExtend($Expectation, $Subject),
                $Expectation instanceof Expected\NotImplement => self::notImplement($Expectation, $Subject),
                default => throw new InvalidArgumentException('Pest does not check '.$Expectation::class.'.'),
            });
        }

        expect($offenders)->toBeEmpty(self::listed(ucfirst($Expectation->describe()).'.', $offenders));
    }

    /** @return list<string> */
    private static function beOfKind(Expected\BeOfKind $Expectation, Subject $Subject): array
    {
        $matches = $Expectation->backedBy === null
            ? $Subject->kind === $Expectation->value
            : $Subject->kind === Kind::Enum && $Subject->backing === $Expectation->backedBy;

        return self::is($matches, $Subject);
    }

    /** @return list<string> */
    private static function is(bool $passes, Subject $Subject): array
    {
        return $passes ? [] : [(string) $Subject->class];
    }

    private static function shortName(string $class): string
    {
        $position = strrpos($class, '\\');

        return $position === false ? $class : substr($class, $position + 1);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    private static function normalized(Subject $Subject, string $field, Closure $read): mixed
    {
        /** @var WeakMap<Subject, array<string, mixed>> $cache */
        static $cache = new WeakMap;

        $fields = $cache[$Subject] ?? [];

        if (array_key_exists($field, $fields)) {
            return $fields[$field];
        }

        $fields[$field] = $read();
        $cache[$Subject] = $fields;

        return $fields[$field];
    }

    private static function loweredName(string $name): string
    {
        return strtolower(ltrim($name, '\\'));
    }

    /** @return list<string> */
    private static function parents(Subject $Subject): array
    {
        return self::normalized($Subject, 'parents', fn (): array => array_map(strtolower(...), $Subject->parents()));
    }

    /** @return array<string, true> */
    private static function parentsSet(Subject $Subject): array
    {
        return self::normalized($Subject, 'parentsSet', fn (): array => array_fill_keys(self::parents($Subject), true));
    }

    /** @return list<string> */
    private static function interfaces(Subject $Subject): array
    {
        return self::normalized($Subject, 'interfaces', fn (): array => array_map(self::loweredName(...), $Subject->interfaces()));
    }

    /** @return array<string, true> */
    private static function interfacesSet(Subject $Subject): array
    {
        return self::normalized($Subject, 'interfacesSet', fn (): array => array_fill_keys(self::interfaces($Subject), true));
    }

    /** @return list<string> */
    private static function traits(Subject $Subject): array
    {
        return self::normalized($Subject, 'traits', fn (): array => array_map(self::loweredName(...), $Subject->traits()));
    }

    /** @return array<string, true> */
    private static function traitsSet(Subject $Subject): array
    {
        return self::normalized($Subject, 'traitsSet', fn (): array => array_fill_keys(self::traits($Subject), true));
    }

    /** @return list<string> */
    private static function methods(Subject $Subject): array
    {
        return self::normalized($Subject, 'methods', fn (): array => array_map(strtolower(...), $Subject->methods()));
    }

    /** @return array<string, true> */
    private static function methodsSet(Subject $Subject): array
    {
        return self::normalized($Subject, 'methodsSet', fn (): array => array_fill_keys(self::methods($Subject), true));
    }

    /** @return array<string, string> lowercased name to original name */
    private static function publicMethods(Subject $Subject): array
    {
        return self::normalized($Subject, 'publicMethods', function () use ($Subject): array {
            $methods = [];

            foreach ($Subject->publicMethods() as $method) {
                $methods[strtolower($method)] = $method;
            }

            return $methods;
        });
    }

    /** @return array<string, string> */
    private static function returnTypes(Subject $Subject): array
    {
        return self::normalized($Subject, 'returnTypes', fn (): array => $Subject->returnTypes());
    }

    /** @return list<string> */
    private static function unresolvedList(Subject $Subject): array
    {
        return self::normalized($Subject, 'unresolved', fn (): array => $Subject->unresolved());
    }

    /** @return list<string> */
    private static function extend(Expected\Extend $Expectation, Subject $Subject): array
    {
        if (isset(self::parentsSet($Subject)[strtolower($Expectation->value)])) {
            return [];
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).", so it is not known to extend $Expectation->value"];
        }

        return ["$Subject->class does not extend $Expectation->value"];
    }

    /** @return list<string> */
    private static function extendNothing(Subject $Subject): array
    {
        $offenders = [];
        $parents = $Subject->parents();

        if ($parents !== []) {
            $offenders[] = "$Subject->class extends ".implode(', ', $parents);
        }

        if (self::unresolvedList($Subject) !== []) {
            $offenders[] = self::unresolved($Subject);
        }

        return $offenders;
    }

    /**
     * @param  list<string>  $wanted
     * @param  array<string, true>  $known
     * @return list<string>
     */
    private static function named(array $wanted, array $known, Closure $missing, Subject $Subject, string $verb): array
    {
        $absent = array_values(array_filter(
            $wanted,
            fn (string $name): bool => ! isset($known[self::loweredName($name)]),
        ));

        if ($absent === []) {
            return [];
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to '.$verb.' '.implode(', ', $absent)];
        }

        return array_map($missing, $absent);
    }

    /** @return list<string> */
    private static function haveAttributes(Expected\HaveAttributes $Expectation, Subject $Subject): array
    {
        $attributes = self::attributesSet($Subject);
        $offenders = [];

        foreach ($Expectation->values as $attribute) {
            if (! isset($attributes[self::loweredName($attribute)])) {
                $offenders[] = "$Subject->class is missing attribute $attribute";
            }
        }

        return $offenders;
    }

    /** @return list<string> */
    private static function notHaveAttributes(Expected\NotHaveAttributes $Expectation, Subject $Subject): array
    {
        $attributes = self::attributesSet($Subject);
        $offenders = [];

        foreach ($Expectation->values as $attribute) {
            if (isset($attributes[self::loweredName($attribute)])) {
                $offenders[] = "$Subject->class has attribute $attribute";
            }
        }

        return $offenders;
    }

    /** @return list<string> */
    private static function attributes(Subject $Subject): array
    {
        return self::normalized($Subject, 'attributes', fn (): array => array_map(self::loweredName(...), $Subject->attributes()));
    }

    /** @return array<string, true> */
    private static function attributesSet(Subject $Subject): array
    {
        return self::normalized($Subject, 'attributesSet', fn (): array => array_fill_keys(self::attributes($Subject), true));
    }

    /** @return list<string> */
    private static function notHaveSuffix(Expected\NotHaveSuffix $Expectation, Subject $Subject): array
    {
        $offenders = [];

        foreach ($Expectation->values as $suffix) {
            if (str_ends_with((string) $Subject->class, $suffix)) {
                $offenders[] = "$Subject->class ends with $suffix";
            }
        }

        return $offenders;
    }

    /** @return list<string> */
    private static function beInvokable(Subject $Subject): array
    {
        if (isset(self::methodsSet($Subject)['__invoke'])) {
            return [];
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to be invokable'];
        }

        return ["$Subject->class is not invokable"];
    }

    /** @return list<string> */
    private static function haveNoConstructor(Subject $Subject): array
    {
        if (isset(self::methodsSet($Subject)['__construct'])) {
            return ["$Subject->class has a constructor"];
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to have no constructor'];
        }

        return [];
    }

    /** @return list<string> */
    private static function haveMethods(Expected\HaveMethods $Expectation, Subject $Subject): array
    {
        $methods = self::methodsSet($Subject);
        $absent = array_values(array_filter(
            $Expectation->values,
            fn (string $method): bool => ! isset($methods[strtolower($method)]),
        ));

        if ($absent === []) {
            return [];
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to have '.implode(', ', $absent)];
        }

        return array_map(fn (string $method): string => "$Subject->class does not have method $method", $absent);
    }

    /** @return list<string> */
    private static function haveNoPublicMethodsBesides(Expected\HaveNoPublicMethodsBesides $Expectation, Subject $Subject): array
    {
        $allowed = array_fill_keys(array_map(strtolower(...), $Expectation->values), true);
        $offenders = [];

        foreach (self::publicMethods($Subject) as $lowered => $method) {
            if (! isset($allowed[$lowered])) {
                $offenders[] = "$Subject->class has public method $method";
            }
        }

        if ($offenders !== []) {
            return $offenders;
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to have no other public methods'];
        }

        return [];
    }

    /** @return list<string> */
    private static function haveReturnType(Expected\HaveReturnType $Expectation, Subject $Subject): array
    {
        $returnTypes = self::returnTypes($Subject);
        $offenders = [];

        foreach ($Expectation->on as $method) {
            $type = $returnTypes[strtolower($method)] ?? null;

            if ($type === null || ! $Expectation->matches($type)) {
                $offenders[] = "$Subject->class::$method";
            }
        }

        return $offenders;
    }

    /** @return list<string> */
    private static function notBeOfKind(Expected\NotBeOfKind $Expectation, Subject $Subject): array
    {
        $offenders = [];

        foreach ($Expectation->values as $Kind) {
            if ($Subject->kind === $Kind) {
                $offenders[] = "$Subject->class is a {$Kind->value}";
            }
        }

        return $offenders;
    }

    /** @return list<string> */
    private static function notExtend(Expected\NotExtend $Expectation, Subject $Subject): array
    {
        $parents = self::parentsSet($Subject);
        $offenders = [];

        foreach ($Expectation->values as $parent) {
            if (isset($parents[self::loweredName($parent)])) {
                $offenders[] = "$Subject->class extends $parent";
            }
        }

        if ($offenders !== []) {
            return $offenders;
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to extend none of '.implode(', ', $Expectation->values)];
        }

        return [];
    }

    /** @return list<string> */
    private static function notImplement(Expected\NotImplement $Expectation, Subject $Subject): array
    {
        $interfaces = self::interfacesSet($Subject);
        $offenders = [];

        foreach ($Expectation->values as $interface) {
            if (isset($interfaces[self::loweredName($interface)])) {
                $offenders[] = "$Subject->class implements $interface";
            }
        }

        if ($offenders !== []) {
            return $offenders;
        }

        if (self::unresolvedList($Subject) !== []) {
            return [self::unresolved($Subject).', so it is not known to implement none of '.implode(', ', $Expectation->values)];
        }

        return [];
    }

    private static function unresolved(Subject $Subject): string
    {
        return self::normalized(
            $Subject,
            'unresolvedMessage',
            fn (): string => "$Subject->class has ancestors that were not found: ".implode(', ', self::unresolvedList($Subject)),
        );
    }

    /**
     * Pest prints what is wrong, and not what it was found in.
     *
     * @param  array<string>  $offenders
     */
    public static function listed(string $why, array $offenders): string
    {
        return implode("\n- ", [$why, ...array_values($offenders)]);
    }
}
