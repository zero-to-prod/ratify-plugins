<?php

namespace Zerotoprod\RatifyPlugins\ModelConstruction;

use BackedEnum;
use InvalidArgumentException;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** The classes of a layer are built in one way, or by one class. Register one for each layer. */
final readonly class ModelConstruction implements Plugin
{
    /** What a builder may be given: nothing, as it may not be called, what `$Request->header()` returns, an array that is written there, or anything. */
    private const array arguments = ['never', 'requestHeaders', 'arrayLiteral', 'any'];

    /** What the variable that takes it is called: anything, or the name of the class as it is or beginning in lower case. */
    private const array variables = ['any', 'className', 'camelCase'];

    /**
     * @param  string  $name  what an exemption calls it, as `ModelConstructionRule:name`, and its identifier
     * @param  BackedEnum|string  $layer  the folder or namespace of the classes, which PhpStan refuses when it is not there
     * @param  list<string>  $builders  the static methods that build one
     * @param  string  $argument  one of the arguments
     * @param  string  $message  what to do instead
     * @param  string  $variable  one of the variables
     * @param  list<BackedEnum|string>  $except  what may build one in any way, as folders, namespaces or classes
     *
     * @throws InvalidArgumentException when the argument or the variable is not one of those, which would change what is reported without an error
     */
    public function __construct(
        private string $name,
        private BackedEnum|string $layer,
        private array $builders,
        private string $argument,
        private string $message,
        private string $variable = 'any',
        private array $except = [],
    ) {
        in_array($argument, self::arguments, true) || throw new InvalidArgumentException("$name has $argument as its argument, which is none of ".implode(', ', self::arguments).'.');
        in_array($variable, self::variables, true) || throw new InvalidArgumentException("$name has $variable as its variable, which is none of ".implode(', ', self::variables).'.');
    }

    public function plugins(): array
    {
        return [new PhpStanRule(ModelConstructionRule::class, [
            'layer' => $this->layer, 'builders' => $this->builders, 'argument' => $this->argument, 'message' => $this->message,
            ...$this->variable === 'any' ? [] : ['variable' => $this->variable],
        ], $this->name, except: $this->except, mustExist: [$this->layer])];
    }
}
