<?php

namespace App\Services\Profile;

use App\Contracts\RuleSetYears;
use App\Models\TaxpayerProfile;
use Carbon\CarbonImmutable;

/**
 * Serves the profile of one YA to F1, F2, F3 and F4 (IF-11, IF-12, IF-13; SRS-F0-15 points 1 to 3, 5 and 6).
 * Read only for the caller: no feature writes profile data.
 */
final class ProfileFacts
{
    public function __construct(
        private readonly ProfileCopier $copier,
        private readonly ProfileGate $gate,
        private readonly DependantService $dependants,
        private readonly RuleSetYears $ruleYears,
    ) {}

    /**
     * Creates the YA's profile first when it has none and the YA has a rule set (SRS-F0-04). For a YA with no rule set,
     * or when the user has no profile at all, it answers with an empty profile and creates no row (SD-F0-19).
     *
     * @return array<string, mixed>
     */
    public function forYa(string $userId, int $year, ?CarbonImmutable $at = null): array
    {
        $this->copier->ensure($userId, $year, $at);

        $profile = TaxpayerProfile::query()
            ->where('user_id', $userId)->where('year', $year)->where('is_current', true)->whereNull('deleted_at')->first();

        $status = $this->gate->status($userId, $year);

        if ($profile === null) {
            return [
                'ya' => $year, 'profile_id' => null, 'row_id' => null, 'version_no' => null, 'state' => null,
                'locked' => false, 'completeness' => $status['percent'], 'complete' => false,
                'facts' => array_fill_keys(ProfileQuestions::FACT_COLUMNS, null),
                'dependants' => [],
            ];
        }

        $cards = $this->dependants->list($userId, $year);

        return [
            'ya' => $year,
            'profile_id' => $profile->profile_id,
            'row_id' => $profile->row_id,
            'version_no' => $profile->version_no,
            'state' => $profile->state,
            // PLACEHOLDER: the lock is read from F1's UserTaxYear (SRS-F0-10), which is not built yet.
            'locked' => false,
            'completeness' => $status['percent'],
            'complete' => $status['complete'],
            'facts' => ProfileGate::factsOf($profile),
            'dependants' => array_map(fn (array $c) => [
                'dependant_id' => $c['dependant']->dependant_id,
                'row_id' => $c['dependant']->row_id,
                'person_key' => $c['dependant']->person_key,
                'display_name' => $c['dependant']->display_name,
                'type' => $c['dependant']->type,
                'date_of_birth' => $c['dependant']->date_of_birth->format('Y-m-d'),
                'is_disabled' => $c['dependant']->is_disabled,
                'is_unmarried' => $c['dependant']->is_unmarried,
                'education_level' => $c['dependant']->education_level,
                'relief_shared' => $c['dependant']->relief_shared,                   // DA-26, needed by R20 to R22
                'own_income_above_relief' => $c['dependant']->own_income_above_relief,
                'age_at_period_end' => $c['age'],
            ], $cards),
        ];
    }

    /** The YAs the YA selector of F0 lists (TC-F0-32). @return list<int> newest first */
    public function selectableYears(): array
    {
        return array_reverse($this->ruleYears->years());
    }
}
