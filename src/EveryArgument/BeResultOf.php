<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use InvalidArgumentException;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Call;
use Zerotoprod\RatifyPlugins\PhpStan\CallList;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/** What one of these calls returns. */
final readonly class BeResultOf implements Checked
{
    /**
     * @param  array<int|string, mixed>  $calls  as CallList takes them
     *
     * @throws InvalidArgumentException when there is none
     */
    public function __construct(private array $calls)
    {
        $calls !== [] || throw new InvalidArgumentException('BeResultOf has no call, so nothing would pass.');
    }

    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void
    {
        new CallList($Places, $this->calls)->assertExist($ReflectionProvider);
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        $Call = Call::of($Expr, $Scope);

        return $Call !== null && new CallList($Places, $this->calls)->match($Call) !== null;
    }

    public function replacements(Expr $Expr): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beResultOf' => $this->calls];
    }
}
