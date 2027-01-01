<?php

namespace Acme\Fixture\Actions\Fixtures\EnumBranch;

enum Status: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Pending = 'pending';

    public function isOpen(): bool // report
    {
        return $this === self::Open;
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
            self::Pending => 'Pending',
        };
    }
}

enum Suit: string
{
    case Hearts = 'hearts';
    case Spades = 'spades';
}

final class Limits
{
    public const int Max = 3;
}

final readonly class Lookup
{
    public function twoCases(Status $Status): bool // report
    {
        return $Status === Status::Open || $Status === Status::Closed;
    }

    public function notIdentical(Status $Status): bool // report
    {
        return $Status !== Status::Open && $Status !== Status::Pending;
    }

    public function oneCase(Status $Status): bool
    {
        return $Status === Status::Open;
    }

    public function oneCaseTwice(Status $Status): bool
    {
        return $Status === Status::Open || $Status === Status::Open;
    }

    public function oneCaseOfEachEnum(Status $Status, Suit $Suit): bool
    {
        return $Status === Status::Open && $Suit === Suit::Hearts;
    }

    public function valueOfCase(Status $Status): bool // report
    {
        return $Status->value === Status::Open->value || $Status->value === Status::Closed->value;
    }

    public function labelOfCase(Status $Status): bool // report
    {
        return Status::Open->label() === $Status->label() || $Status === Status::Closed;
    }

    public function nullsafe(?Status $Status): bool // report
    {
        return Status::Open?->label() === $Status?->label() || $Status === Status::Closed;
    }

    public function nullsafeValue(?Status $Status): bool // report
    {
        return Status::Open?->value === 'open' || Status::Closed?->value === 'closed';
    }

    public function oneCaseAndAValue(Status $Status): bool
    {
        return $Status === Status::Open || $Status->value === 'closed';
    }

    public function looseEquality(Status $Status): bool
    {
        return $Status == Status::Open || $Status == Status::Closed;
    }

    public function inArray(Status $Status): bool
    {
        return in_array($Status, [Status::Open, Status::Closed], true);
    }

    public function matchArms(Status $Status): string
    {
        return match ($Status) {
            Status::Open => 'open',
            Status::Closed => 'closed',
            default => 'other',
        };
    }

    public function constants(Status $Status): bool
    {
        return $Status === Status::Open || $Status === Limits::Max || $Status === Missing::Value;
    }

    /** @param  list<Status>  $statuses */
    public function inClosure(array $statuses): array // report
    {
        return array_values(array_filter($statuses, fn (Status $Status): bool => $Status === Status::Open || $Status === Status::Closed));
    }
}

function lookupFunction(Status $Status): bool
{
    return $Status === Status::Open || $Status === Status::Closed;
}
