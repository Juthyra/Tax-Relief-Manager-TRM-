<?php

namespace App\Services\Profile;

use App\Models\Dependant;
use App\Models\TaxpayerProfile;

/**
 * The gate (SRS-F0-03 point 5). F1, F2, F3 and F4 ask it about a YA before they calculate,
 * show relief status or amounts, or accept income or an expense dated in that YA.
 * The profile screen, the tax-year history, the data export and sign-out never ask it.
 * It reads stored rows only, so it also works from device data.
 */
final class ProfileGate
{
    /**
     * @return array{ya: int, complete: bool, status: string, label: string, percent: int, answered: int, visible: int, open: list<array{id: string, label: string}>, next_question: ?string}
     */
    public function status(string $userId, int $year): array
    {
        $profile = TaxpayerProfile::query()
            ->where('user_id', $userId)->where('year', $year)->where('is_current', true)
            ->whereNull('deleted_at')->first();

        // No profile row yet: every fact is open (the empty profile of TC-F0-32).
        $facts = $profile === null ? [] : self::factsOf($profile);
        $dependantsAnswered = $profile !== null && self::dependantsComplete($profile->profile_id);

        $result = ProfileCompleteness::evaluate($facts, $dependantsAnswered);

        return [
            'ya' => $year,
            'complete' => $result['complete'],
            'status' => $result['status'],
            'label' => $result['label'],
            'percent' => $result['percent'],
            'answered' => $result['answered'],
            'visible' => $result['visible'],
            'open' => $result['open'],
            'next_question' => $result['open'][0]['id'] ?? null,
        ];
    }

    /** @throws ProfileIncomplete */
    public function assertComplete(string $userId, int $year): void
    {
        $status = $this->status($userId, $year);

        if (! $status['complete']) {
            throw new ProfileIncomplete($year, $status['open']);
        }
    }

    /** @return array<string, mixed> */
    public static function factsOf(TaxpayerProfile $profile): array
    {
        $facts = [];
        foreach (ProfileQuestions::FACT_COLUMNS as $column) {
            $value = $profile->getAttribute($column);
            $facts[$column] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        return $facts;
    }

    /** Every current dependant has every field it needs (SRS-F0-07 point 5). */
    public static function dependantsComplete(string $profileId): bool
    {
        return Dependant::query()
            ->where('profile_id', $profileId)->where('is_current', true)->whereNull('deleted_at')
            ->get()
            ->every(fn (Dependant $d) => self::dependantIsComplete($d));
    }

    public static function dependantIsComplete(Dependant $d): bool
    {
        if ($d->is_disabled === null) {
            return false;
        }

        // Parents have no is_unmarried, education_level, relief_shared or own_income_above_relief.
        if ($d->type === 'child') {
            return $d->is_unmarried !== null && $d->education_level !== null
                && $d->relief_shared !== null && $d->own_income_above_relief !== null;
        }

        return true;
    }
}
