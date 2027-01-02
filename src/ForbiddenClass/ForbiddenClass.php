<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenClass;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** These classes and namespaces are not named here. Register one for each reason. */
final readonly class ForbiddenClass implements Preset
{
    /**
     * @param  list<string>  $classes  classes and namespaces, in an import or in code. Laravel has a global name for each facade as well, such as `DB`
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenClassRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  Selector|null  $declaring  the classes it is about, by the namespaces that declare one
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when it forbids no class
     */
    public function __construct(
        private array $classes,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?Selector $declaring = null,
        private ?string $identifier = null,
    ) {
        $classes !== [] || throw new InvalidArgumentException("$name forbids nothing.");
    }

    public function define(): array
    {
        $options = ['classes' => $this->classes, 'instead' => $this->instead];
        $this->declaring === null || $options['declaring'] = $this->declaring;

        return [new PhpStanRule(
            ForbiddenClassRule::class,
            $options,
            name: $this->name,
            in: $this->in,
            except: $this->except,
            owners: $this->owners,
            mayMatchNothing: $this->mayMatchNothing,
            identifier: $this->identifier,
        )];
    }
}
