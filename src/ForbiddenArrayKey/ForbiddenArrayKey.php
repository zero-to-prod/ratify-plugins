<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenArrayKey;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Array keys in these places are expressions, such as Enum::case->value, never string literals. */
final readonly class ForbiddenArrayKey implements Preset
{
    /**
     * @param  list<BackedEnum|string>  $in  the places it is about, as namespaces, classes or paths
     * @param  string|null  $instead  what to do instead, added to the message
     * @param  string|null  $name  what an exemption calls it, as `ForbiddenArrayKeyRule:name`, and its identifier
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  array<string, int>  $builders  the calls that build an array, by name, with the position of the array
     * @param  bool  $returns  whether a returned array is checked
     * @param  bool  $access  whether `$array['key']` is checked
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     *
     * @throws InvalidArgumentException when it would report nothing, or a position is negative
     */
    public function __construct(
        private array $in,
        private ?string $instead = null,
        private ?string $name = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private array $builders = ['from' => 0],
        private bool $returns = true,
        private bool $access = true,
        private ?string $identifier = null,
    ) {
        if ($builders === [] && ! $returns && ! $access) {
            throw new InvalidArgumentException('ForbiddenArrayKey would report nothing: name a builder, or turn on returns or access.');
        }

        foreach ($builders as $builder => $position) {
            if ($position < 0) {
                throw new InvalidArgumentException("The builder $builder has position $position, which is not 0 or more.");
            }
        }
    }

    public function define(): array
    {
        $options = [
            'builders' => $this->builders,
            'returns' => $this->returns,
            'access' => $this->access,
        ];

        if ($this->instead !== null) {
            $options['instead'] = $this->instead;
        }

        return [new PhpStanRule(
            ForbiddenArrayKeyRule::class,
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
