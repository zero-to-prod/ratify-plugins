<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenCode;

use BackedEnum;
use InvalidArgumentException;
use PhpParser\Node;
use Zerotoprod\Ratify\Plugin;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

/** Code that the project does without, by what it names or how it is written. Register one for each reason. */
final readonly class ForbiddenCode implements Plugin
{
    /**
     * @param  string  $name  what an exemption calls it, as `ForbiddenCodeRule:name`, and its identifier unless it has another
     * @param  string  $message  what to do instead
     * @param  list<string>  $classes  classes and namespaces, in an import or in code. Laravel has a global name for each facade as well, such as `DB`
     * @param  list<string>  $functions
     * @param  list<string>  $services  what the container is asked for by a text, as in `app('config')` or `$app['config']`
     * @param  list<class-string<Node>>  $nodes  what the code is parsed into, such as Match_
     * @param  string|null  $comments  a regular expression for what a comment holds
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as folders, namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     *
     * @throws InvalidArgumentException when it forbids nothing
     */
    public function __construct(
        private string $name,
        private string $message,
        private array $classes = [],
        private array $functions = [],
        private array $services = [],
        private array $nodes = [],
        private ?string $comments = null,
        private ?array $in = null,
        private array $except = [],
        private ?string $identifier = null,
    ) {
        [...$classes, ...$functions, ...$services, ...$nodes] !== [] || $comments !== null || throw new InvalidArgumentException("$name forbids nothing.");
    }

    public function plugins(): array
    {
        return [new PhpStanRule(ForbiddenCodeRule::class, ['message' => $this->message, ...array_filter([
            'classes' => $this->classes, 'functions' => $this->functions, 'services' => $this->services, 'nodes' => $this->nodes, 'comments' => $this->comments,
        ])], $this->name, $this->in, $this->except, $this->identifier)];
    }
}
