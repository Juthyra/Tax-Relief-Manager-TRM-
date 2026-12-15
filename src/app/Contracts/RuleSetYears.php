<?php

namespace App\Contracts;

/**
 * The YAs that have a published rule set. F2 owns this list (SRS-F2-13); F0 asks for it before it creates a profile
 * (SRS-F0-04 point 1, SD-F0-19) and for its YA selector. F2 is not built yet, so ConfiguredRuleSetYears stands in.
 */
interface RuleSetYears
{
    /** @return list<int> the years, oldest first */
    public function years(): array;

    public function has(int $year): bool;
}
