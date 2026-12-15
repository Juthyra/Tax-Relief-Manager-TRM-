<?php

namespace App\Services\Profile;

use App\Events\ProfileChanged;
use App\Models\TaxpayerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Saves the answers of one form submit as one new profile version (SRS-F0-08 points 1 and 3,
 * SRS-F0-02 point 2, SRS-F0-06). The row goes through ProfileStore, which holds the id rules.
 *
 * Not here yet: the lock of a filed YA (SRS-F0-10), EV-03 (SRS-F0-15), the later-years dialog (SRS-F0-09).
 */
final class ProfileService
{
    public function __construct(private readonly ProfileStore $store = new ProfileStore) {}

    /**
     * @param  array<string, mixed>  $changes  fact columns, plus first_home_price as RM text (up to 2 decimals)
     * @return array{saved: bool, profile: ?TaxpayerProfile, errors: array<string, string>, warnings: list<string>, cleared: list<array{id: string, label: string}>}
     */
    public function saveAnswers(string $userId, int $year, array $changes, string $actorId, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');
        $current = $this->current($userId, $year);
        $before = $current === null ? array_fill_keys(ProfileQuestions::FACT_COLUMNS, null) : ProfileGate::factsOf($current);

        $errors = [];

        // The price comes in as RM text; money is stored as sen.
        if (array_key_exists('first_home_price', $changes)) {
            $raw = $changes['first_home_price'];
            unset($changes['first_home_price']);
            if ($raw === null || $raw === '') {
                $changes['first_home_price_sen'] = null;
            } else {
                $sen = ProfileValidator::rmToSen((string) $raw);
                if ($sen === null) {
                    $errors['first_home_price'] = 'Enter an amount in RM with at most 2 decimals.';
                } else {
                    $changes['first_home_price_sen'] = $sen;
                }
            }
        }

        $changes = array_intersect_key($changes, array_flip(ProfileQuestions::FACT_COLUMNS));
        $facts = array_replace($before, $changes);

        $check = ProfileValidator::validate($facts, $changes, $year);
        $errors += $check['errors'];

        if ($errors !== []) {
            return ['saved' => false, 'profile' => $current, 'errors' => $errors, 'warnings' => $check['warnings'], 'cleared' => []];
        }

        // A condition that became false clears the hidden answers in the same save.
        [$facts, $cleared] = ProfileQuestions::clearHidden($facts);

        // SRS-F0-08 point 3: a save that changes no value writes nothing.
        if ($facts === $before && $current !== null) {
            return ['saved' => false, 'profile' => $current, 'errors' => [], 'warnings' => $check['warnings'], 'cleared' => []];
        }
        if ($current === null && array_filter($facts, fn ($v) => $v !== null) === []) {
            return ['saved' => false, 'profile' => null, 'errors' => [], 'warnings' => $check['warnings'], 'cleared' => []];
        }

        $facts['dependants_confirmed'] ??= false; // the column is not nullable (DA-20 keeps it as a flag)

        $row = [
            'row_id' => (string) Str::uuid7(),
            'profile_id' => ProfileIds::profileId($userId, $year),
            'version_no' => $current === null ? 1 : $current->version_no + 1,
            'user_id' => $userId,
            'year' => $year,
            'copied_from_year' => $current?->copied_from_year,
            // The first profile of a user is made by the user for a YA; PROPOSED: it starts active (TC-F0-14 shows Active, Complete).
            'state' => $current?->state ?? 'active',
            'joint_assessment' => $current?->joint_assessment ?? false,
            'created_at' => $at,
            'created_by' => $actorId,
            'updated_at' => $at,
            'updated_by' => $actorId,
        ] + $facts;

        $profile = $this->store->saveProfileRow($row);
        event(new ProfileChanged($year, $profile->profile_id, $profile->version_no));

        return ['saved' => true, 'profile' => $profile, 'errors' => [], 'warnings' => $check['warnings'], 'cleared' => $cleared];
    }

    /**
     * "Confirm profile" on the notice of a copied profile (SRS-F0-04 point 4): state draft becomes active, the facts do not change.
     *
     * @return array{saved: bool, profile: ?TaxpayerProfile}
     */
    public function confirmProfile(string $userId, int $year, string $actorId, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');
        $current = $this->current($userId, $year);

        if ($current === null || $current->state === 'active') {
            return ['saved' => false, 'profile' => $current];
        }

        $row = ProfileGate::factsOf($current) + [
            'row_id' => (string) Str::uuid7(),
            'profile_id' => $current->profile_id,
            'version_no' => $current->version_no + 1,
            'user_id' => $userId,
            'year' => $year,
            'copied_from_year' => $current->copied_from_year,
            'state' => 'active',
            'joint_assessment' => $current->joint_assessment,
            'created_at' => $at, 'created_by' => $actorId,
            'updated_at' => $at, 'updated_by' => $actorId,
        ];
        $profile = $this->store->saveProfileRow($row);
        event(new ProfileChanged($year, $profile->profile_id, $profile->version_no));

        return ['saved' => true, 'profile' => $profile];
    }

    /**
     * "These are all my dependants" or "I have no dependants" (SRS-F0-07 point 5): not offered while a dependant is incomplete.
     *
     * @return array{saved: bool, profile: ?TaxpayerProfile, errors: array<string, string>, warnings: list<string>, cleared: list<array{id: string, label: string}>}
     */
    public function confirmDependants(string $userId, int $year, string $actorId, ?CarbonImmutable $at = null): array
    {
        $current = $this->current($userId, $year);

        if ($current !== null && ! ProfileGate::dependantsComplete($current->profile_id)) {
            return ['saved' => false, 'profile' => $current, 'cleared' => [], 'warnings' => [],
                'errors' => ['dependants_confirmed' => 'Every dependant must be complete before the list can be confirmed.']];
        }

        return $this->saveAnswers($userId, $year, ['dependants_confirmed' => true], $actorId, $at);
    }

    /** SRS-F0-02 point 5. @return array<string, string> errors; empty when saved */
    public function saveAccount(User $user, ?string $name, ?string $language): array
    {
        $errors = ProfileValidator::validateAccount($name, $language);

        if ($errors === []) {
            $user->forceFill(array_filter(['name' => $name, 'language' => $language], fn ($v) => $v !== null))->save();
        }

        return $errors;
    }

    private function current(string $userId, int $year): ?TaxpayerProfile
    {
        return TaxpayerProfile::query()
            ->where('user_id', $userId)->where('year', $year)->where('is_current', true)
            ->whereNull('deleted_at')->first();
    }
}
