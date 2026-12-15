<?php

namespace App\Services\Profile;

use DateTimeImmutable;

/**
 * Validation of profile facts (SRS-F0-06, SRS-F0-02 points 4 and 5).
 * Errors block the save. Warnings allow it.
 */
final class ProfileValidator
{
    public const R1_RESIDENT_ONLY = 'R1 supports resident individuals only. Non-resident tax is not included.';

    public const MAX_PRICE_SEN = 9_999_999_999; // RM 99,999,999.99

    /**
     * @param  array<string, mixed>  $facts  the facts after the change is merged (first_home_price_sen in sen)
     * @param  array<string, mixed>  $changes  what the user sent
     * @return array{errors: array<string, string>, warnings: list<string>}
     */
    public static function validate(array $facts, array $changes, int $year): array
    {
        $errors = [];
        $warnings = [];

        if (array_key_exists('residency_status', $changes) && $changes['residency_status'] !== null) {
            if ($changes['residency_status'] === 'non_resident') {
                $errors['residency_status'] = self::R1_RESIDENT_ONLY;
            } elseif ($changes['residency_status'] !== 'resident') {
                $errors['residency_status'] = 'Residency must be Yes (resident).';
            }
        }

        if (array_key_exists('marital_status', $changes) && $changes['marital_status'] !== null
            && ! in_array($changes['marital_status'], ['single', 'married', 'divorced', 'widowed'], true)) {
            $errors['marital_status'] = 'Choose single, married, divorced or widowed.';
        }

        // A spouse or alimony answer sent while its question is not shown (SRS-F0-06).
        foreach (['spouse_has_income' => 'Q3', 'spouse_is_disabled' => 'Q4', 'pays_alimony' => 'Q5',
            'spouse_foreign_income_above_limit' => 'Q11'] as $field => $q) {
            if (($changes[$field] ?? null) !== null && ! ProfileQuestions::isShown($q, $facts)) {
                $errors[$field] = "This question is not asked for the marital status chosen ({$q}).";
            }
        }

        $spa = $facts['first_home_spa_date'] ?? null;
        if ($spa !== null) {
            $date = self::parseDate((string) $spa);
            if ($date === null) {
                $errors['first_home_spa_date'] = 'Enter a valid date.';
            } else {
                if ($date < new DateTimeImmutable('2025-01-01') || $date > new DateTimeImmutable('2027-12-31')) {
                    $warnings[] = 'First-home loan relief is for an agreement signed from 01/01/2025 to 31/12/2027';
                }
                if ($date > new DateTimeImmutable("{$year}-12-31")) {
                    $warnings[] = 'The agreement is dated after this YA';
                }
            }
        }

        $price = $facts['first_home_price_sen'] ?? null;
        if ($price !== null) {
            if ($price <= 0 || $price > self::MAX_PRICE_SEN) {
                $errors['first_home_price'] = 'The price must be above RM 0.00 and at most RM 99,999,999.99.';
            } elseif ($price > 75_000_000) {
                $warnings[] = 'No relief tier covers a price above RM 750,000';
            }
        }

        return ['errors' => $errors, 'warnings' => array_values(array_unique($warnings))];
    }

    /** RM text with up to 2 decimals to sen. Null when it is not an amount in that form (a third decimal is an error). */
    public static function rmToSen(string $rm): ?int
    {
        if (! preg_match('/^(\d{1,12})(?:\.(\d{1,2}))?$/', trim($rm), $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** SRS-F0-02 point 5: name 1 to 100 characters, language English or Bahasa Malaysia. @return array<string, string> */
    public static function validateAccount(?string $name, ?string $language): array
    {
        $errors = [];

        if ($name !== null && (mb_strlen(trim($name)) < 1 || mb_strlen($name) > 100)) {
            $errors['name'] = 'The name must be 1 to 100 characters.';
        }
        if ($language !== null && ! in_array($language, ['en', 'ms'], true)) {
            $errors['language'] = 'The language must be English (en) or Bahasa Malaysia (ms).';
        }

        return $errors;
    }

    public static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
