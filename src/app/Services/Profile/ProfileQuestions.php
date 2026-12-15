<?php

namespace App\Services\Profile;

/**
 * The profile questions of B3.1 and when each one is shown (SRS-F0-02, SD-F0-14).
 * Every visible question is mandatory. A hidden question is not applicable: its answer is cleared.
 *
 * $facts is an array keyed by the TaxpayerProfile column names; null means "open".
 */
final class ProfileQuestions
{
    /** The fact columns that the questions fill (Q7 also uses dependants_confirmed and the Dependant rows). */
    public const FACT_COLUMNS = [
        'residency_status', 'marital_status', 'spouse_has_income', 'spouse_is_disabled', 'pays_alimony',
        'is_disabled', 'dependants_confirmed', 'has_first_home', 'first_home_spa_date', 'first_home_price_sen',
        'spouse_foreign_income_above_limit', 'is_pensionable_public_servant', 'first_home_earns_income',
    ];

    /** @return list<array{id: string, label: string, fields: list<string>, affects: string}> */
    public static function all(): array
    {
        return [
            ['id' => 'Q1', 'label' => 'Malaysian tax resident', 'fields' => ['residency_status'], 'affects' => 'R01 and every rate'],
            ['id' => 'Q2', 'label' => 'Marital status', 'fields' => ['marital_status'], 'affects' => 'R03, R04, spouse rebate'],
            ['id' => 'Q3', 'label' => 'Spouse has income', 'fields' => ['spouse_has_income'], 'affects' => 'R03, spouse rebate'],
            ['id' => 'Q4', 'label' => 'Spouse is disabled', 'fields' => ['spouse_is_disabled'], 'affects' => 'R04'],
            ['id' => 'Q5', 'label' => 'Pays alimony', 'fields' => ['pays_alimony'], 'affects' => 'R03'],
            ['id' => 'Q6', 'label' => 'Disabled', 'fields' => ['is_disabled'], 'affects' => 'R02, R09'],
            ['id' => 'Q7', 'label' => 'Dependants', 'fields' => ['dependants_confirmed'], 'affects' => 'R20, R21, R22, R07, R08, R23, R24'],
            ['id' => 'Q8', 'label' => 'First-home loan', 'fields' => ['has_first_home'], 'affects' => 'R06'],
            ['id' => 'Q9', 'label' => 'SPA date', 'fields' => ['first_home_spa_date'], 'affects' => 'R06'],
            ['id' => 'Q10', 'label' => 'Home price', 'fields' => ['first_home_price_sen'], 'affects' => 'R06 tier'],
            ['id' => 'Q11', 'label' => 'Spouse income from outside Malaysia above RM 4,000', 'fields' => ['spouse_foreign_income_above_limit'], 'affects' => 'R03'],
            ['id' => 'Q12', 'label' => 'Public servant under the pension scheme', 'fields' => ['is_pensionable_public_servant'], 'affects' => 'R14'],
            ['id' => 'Q13', 'label' => 'Home rented out or earning income', 'fields' => ['first_home_earns_income'], 'affects' => 'R06'],
        ];
    }

    /** The "Shown when" column of B3.1. @param array<string, mixed> $facts */
    public static function isShown(string $id, array $facts): bool
    {
        $married = ($facts['marital_status'] ?? null) === 'married';
        $firstHome = ($facts['has_first_home'] ?? null) === true;

        return match ($id) {
            'Q3', 'Q4' => $married,
            'Q5' => ($facts['marital_status'] ?? null) === 'divorced',
            'Q9', 'Q10', 'Q13' => $firstHome,
            'Q11' => $married && ($facts['spouse_is_disabled'] ?? null) === false,
            default => true, // Q1, Q2, Q6, Q7, Q8, Q12
        };
    }

    /** @param array<string, mixed> $facts @return list<array{id: string, label: string, fields: list<string>, affects: string}> */
    public static function visible(array $facts): array
    {
        return array_values(array_filter(self::all(), fn (array $q) => self::isShown($q['id'], $facts)));
    }

    /**
     * Q7 counts as answered when the list is confirmed and every dependant is complete (SRS-F0-03 point 1);
     * the caller passes that as $dependantsAnswered. Every other question is answered when its fact is not null.
     *
     * @param  array{id: string, fields: list<string>}  $question
     * @param  array<string, mixed>  $facts
     */
    public static function isAnswered(array $question, array $facts, bool $dependantsAnswered): bool
    {
        if ($question['id'] === 'Q7') {
            return ($facts['dependants_confirmed'] ?? false) === true && $dependantsAnswered;
        }

        foreach ($question['fields'] as $field) {
            if (($facts[$field] ?? null) === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Facts of hidden questions are not applicable, so they become null (SRS-F0-02 point 2).
     *
     * @param  array<string, mixed>  $facts
     * @return array{0: array<string, mixed>, 1: list<array{id: string, label: string}>} the facts, and the answers that were cleared
     */
    public static function clearHidden(array $facts): array
    {
        $cleared = [];

        foreach (self::all() as $q) {
            if (self::isShown($q['id'], $facts)) {
                continue;
            }
            foreach ($q['fields'] as $field) {
                if (($facts[$field] ?? null) !== null) {
                    $facts[$field] = null;
                    $cleared[] = ['id' => $q['id'], 'label' => $q['label']];
                }
            }
        }

        return [$facts, $cleared];
    }
}
