<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use Zerotoprod\Ratify\Contribution;
use Zerotoprod\RatifyPlugins\Leaf;

/** A class that the rules of one plugin share, which PHPStan gives to each that takes it. */
final readonly class PhpStanService implements Contribution
{
    use Leaf;

    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $arguments  of its constructor, by name. A folder is given by its case, and becomes the name of its layer
     */
    public function __construct(public string $class, public array $arguments = []) {}

    public function key(): string
    {
        return $this->class;
    }
}
