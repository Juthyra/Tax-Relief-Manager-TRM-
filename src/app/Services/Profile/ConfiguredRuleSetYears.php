<?php

namespace App\Services\Profile;

use App\Contracts\RuleSetYears;

/** Stand-in for F2 until it exists: the years come from config/trm.php (2025, 2026 and 2027 in R1, SRS-F1-01). */
final class ConfiguredRuleSetYears implements RuleSetYears
{
    public function years(): array
    {
        $years = array_map('intval', (array) config('trm.rule_set_years', []));
        sort($years);

        return array_values(array_unique($years));
    }

    public function has(int $year): bool
    {
        return in_array($year, $this->years(), true);
    }
}
