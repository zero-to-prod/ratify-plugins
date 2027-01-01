<?php

namespace Acme\Fixture\Actions\Fixtures\EnumBranchMaxCases;

enum Tier: string
{
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';

    public function isGold(): bool // report
    {
        return $this === self::Gold;
    }
}

final readonly class Ranking
{
    public function pair(Tier $Tier): bool
    {
        return $Tier === Tier::Bronze || $Tier === Tier::Silver;
    }

    public function trio(Tier $Tier): bool // report
    {
        return $Tier === Tier::Bronze || $Tier === Tier::Silver || $Tier === Tier::Gold;
    }
}
