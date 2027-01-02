<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenComment;

use BackedEnum;
use Zerotoprod\Ratify\Preset;
use Zerotoprod\Ratify\Selector;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** These comments are not written here. Register one for each reason. */
final readonly class ForbiddenComment implements Preset
{
    /**
     * @param  string  $matching  a regular expression for what a comment holds
     * @param  string  $instead  what to do instead
     * @param  string  $name  what an exemption calls it, as `ForbiddenCommentRule:name`, and its identifier unless it has another
     * @param  list<BackedEnum|string>|null  $in  the only places it is about, as namespaces, classes or paths. Everywhere without it
     * @param  list<BackedEnum|string>  $except  places it is not about
     * @param  list<BackedEnum|string>  $owners  places it is not about, as the owners of what it forbids. None is accounted for, so one that changes nothing is not reported
     * @param  list<BackedEnum|string>  $mayMatchNothing  the places that may match nothing
     * @param  Selector|null  $declaring  the classes it is about, by the namespaces that declare one
     * @param  string|null  $identifier  that of its errors, when it has another than the name
     */
    public function __construct(
        private string $matching,
        private string $instead,
        private string $name,
        private ?array $in = null,
        private array $except = [],
        private array $owners = [],
        private array $mayMatchNothing = [],
        private ?Selector $declaring = null,
        private ?string $identifier = null,
    ) {
        Syntax::assertPattern($matching, '`matching`');
    }

    public function define(): array
    {
        $options = ['matching' => $this->matching, 'instead' => $this->instead];
        $this->declaring === null || $options['declaring'] = $this->declaring;

        return [new PhpStanRule(
            ForbiddenCommentRule::class,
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
