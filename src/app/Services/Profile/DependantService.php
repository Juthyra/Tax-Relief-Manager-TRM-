<?php

namespace App\Services\Profile;

use App\Models\Dependant;
use App\Events\ProfileChanged;
use App\Models\TaxpayerProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Dependants of one YA's profile (SRS-F0-07, SD-F0-06, SD-F0-10, SD-F0-13).
 * Every add, change and removal inserts a new version row through ProfileStore (SRS-F0-08 point 2).
 * It never changes the profile row or dependants_confirmed (SRS-F0-07 point 5).
 *
 * Not here yet: the lock of a filed YA (SRS-F0-10), EV-03 (SRS-F0-15), the copy to a new YA (SRS-F0-04).
 */
final class DependantService
{
    public const MAX_PER_YA = 20;

    public const EDUCATION_LEVELS = ['none', 'school', 'pre_university', 'diploma_or_above_my', 'degree_or_above_overseas', 'other'];

    /** Fields that only a child has (SRS-F0-07 point 2). */
    private const CHILD_ONLY = ['is_unmarried', 'education_level', 'relief_shared', 'own_income_above_relief'];

    private const BOOLS = ['is_disabled', 'is_unmarried', 'relief_shared', 'own_income_above_relief'];

    public function __construct(private readonly ProfileStore $store = new ProfileStore) {}

    /**
     * @param  array<string, mixed>  $input  display_name, type, date_of_birth (Y-m-d), is_disabled, and for a child is_unmarried, education_level, relief_shared, own_income_above_relief
     * @return array{saved: bool, dependant: ?Dependant, errors: array<string, string>}
     */
    public function add(string $userId, int $year, array $input, string $actorId, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');
        $profileId = ProfileIds::profileId($userId, $year);

        $errors = $this->validate($input, $at);
        if ($this->count($profileId) >= self::MAX_PER_YA) {
            $errors['limit'] = 'A YA can have at most '.self::MAX_PER_YA.' dependants.';
        }
        if ($errors !== []) {
            return ['saved' => false, 'dependant' => null, 'errors' => $errors];
        }

        $row = $this->clean($input) + [
            'row_id' => (string) Str::uuid7(),
            'dependant_id' => (string) Str::uuid7(),   // added by the user: UUID v7 (SRS-F0-17 point 3)
            'person_key' => (string) Str::uuid7(),     // never changes (SRS-F0-08 point 2)
            'version_no' => 1,
            'profile_id' => $profileId,
            'created_at' => $at, 'created_by' => $actorId,
            'updated_at' => $at, 'updated_by' => $actorId,
        ];

        return ['saved' => true, 'dependant' => $this->raised($year, $this->store->saveDependantRow($row)), 'errors' => []];
    }

    /**
     * @param  array<string, mixed>  $changes  only the fields to change
     * @return array{saved: bool, dependant: ?Dependant, errors: array<string, string>}
     */
    public function update(string $userId, int $year, string $dependantId, array $changes, string $actorId, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');
        $current = $this->current(ProfileIds::profileId($userId, $year), $dependantId);

        if ($current === null) {
            return ['saved' => false, 'dependant' => null, 'errors' => ['dependant' => 'This dependant is not in this YA.']];
        }

        $merged = array_replace($this->inputOf($current), $changes);
        $errors = $this->validate($merged, $at);
        if ($errors !== []) {
            return ['saved' => false, 'dependant' => $current, 'errors' => $errors];
        }

        $clean = $this->clean($merged);
        if ($clean === $this->clean($this->inputOf($current))) {
            return ['saved' => false, 'dependant' => $current, 'errors' => []]; // no change, no write (SRS-F0-08 point 3)
        }

        return ['saved' => true, 'dependant' => $this->raised($year, $this->nextVersion($current, $clean, $actorId, $at)), 'errors' => []];
    }

    /**
     * Soft delete of this YA's row only (SRS-F0-07 point 6). The new version row carries deleted_at and deleted_by;
     * earlier versions, the other YAs and the expenses that name the person are untouched (SD-F0-13).
     *
     * @return array{saved: bool, dependant: ?Dependant, errors: array<string, string>}
     */
    public function remove(string $userId, int $year, string $dependantId, string $actorId, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');
        $current = $this->current(ProfileIds::profileId($userId, $year), $dependantId);

        if ($current === null) {
            return ['saved' => false, 'dependant' => null, 'errors' => ['dependant' => 'This dependant is not in this YA.']];
        }

        $removed = $this->nextVersion($current, $this->clean($this->inputOf($current)), $actorId, $at, ['deleted_at' => $at, 'deleted_by' => $actorId]);

        return ['saved' => true, 'dependant' => $this->raised($year, $removed), 'errors' => []];
    }

    /** EV-03 after every dependant save (SRS-F0-15 point 4): the version is that of the profile row, or null while there is none. */
    private function raised(int $year, Dependant $saved): Dependant
    {
        $version = TaxpayerProfile::query()->where('profile_id', $saved->profile_id)->where('is_current', true)->value('version_no');
        event(new ProfileChanged($year, $saved->profile_id, $version === null ? null : (int) $version));

        return $saved;
    }

    /**
     * The cards of SRS-F0-07 point 4: every current, not removed dependant with the age at the YA's end and its completeness.
     *
     * @return list<array{dependant: Dependant, age: int, age_label: string, complete: bool, status: string}>
     */
    public function list(string $userId, int $year): array
    {
        return Dependant::query()
            ->where('profile_id', ProfileIds::profileId($userId, $year))->where('is_current', true)->whereNull('deleted_at')
            ->orderBy('date_of_birth')->get()
            ->map(function (Dependant $d) use ($year) {
                $age = self::ageAtYaEnd($d->date_of_birth->format('Y-m-d'), $year);
                $complete = ProfileGate::dependantIsComplete($d);

                return ['dependant' => $d, 'age' => $age, 'age_label' => "Age at 31/12/{$year}: {$age}",
                    'complete' => $complete, 'status' => $complete ? 'Complete' : 'Incomplete'];
            })->all();
    }

    /** Whole years completed on the reference date (SRS-F0-07 point 4). */
    public static function ageOn(string $dateOfBirth, string $reference): int
    {
        $dob = CarbonImmutable::parse($dateOfBirth);
        $ref = CarbonImmutable::parse($reference);
        $age = $ref->year - $dob->year;

        // The birthday of this year has not been reached yet on the reference date.
        if ($ref->format('md') < $dob->format('md')) {
            $age--;
        }

        return max(0, $age);
    }

    /** The default reference date is the YA's period end, 31 December (SRS-F0-07 point 4). */
    public static function ageAtYaEnd(string $dateOfBirth, int $year): int
    {
        return self::ageOn($dateOfBirth, "{$year}-12-31");
    }

    /** @param array<string, mixed> $input @return array<string, string> */
    private function validate(array $input, CarbonImmutable $at): array
    {
        $errors = [];

        $name = $input['display_name'] ?? null;
        if (! is_string($name) || mb_strlen(trim($name)) < 1 || mb_strlen($name) > 50) {
            $errors['display_name'] = 'A nickname of 1 to 50 characters is required. A nickname is enough. Do not enter an identity number.';
        }

        if (! in_array($input['type'] ?? null, ['child', 'parent'], true)) {
            $errors['type'] = 'The type must be child or parent.';
        }

        $dob = $input['date_of_birth'] ?? null;
        $date = is_string($dob) ? ProfileValidator::parseDate($dob) : null;
        if ($date === null) {
            $errors['date_of_birth'] = 'Enter a valid date of birth.';
        } elseif ($date->format('Y-m-d') > $at->format('Y-m-d')) {
            $errors['date_of_birth'] = 'The date of birth cannot be in the future.';
        } elseif ($date->format('Y-m-d') < $at->subYears(120)->format('Y-m-d')) {
            $errors['date_of_birth'] = 'The date of birth cannot be more than 120 years ago.';
        }

        foreach (self::BOOLS as $field) {
            if (isset($input[$field]) && ! is_bool($input[$field])) {
                $errors[$field] = 'Answer Yes or No.';
            }
        }

        $education = $input['education_level'] ?? null;
        if ($education !== null && ! in_array($education, self::EDUCATION_LEVELS, true)) {
            $errors['education_level'] = 'Choose one of the education levels.';
        }

        return $errors;
    }

    /** Only the columns a dependant has; a parent has none of the child-only fields (SRS-F0-07 point 2). @param array<string, mixed> $input @return array<string, mixed> */
    private function clean(array $input): array
    {
        $row = [
            'display_name' => trim((string) ($input['display_name'] ?? '')),
            'type' => $input['type'] ?? null,
            'date_of_birth' => $input['date_of_birth'] ?? null,
            'is_disabled' => $input['is_disabled'] ?? null,
        ];

        foreach (self::CHILD_ONLY as $field) {
            $row[$field] = ($row['type'] === 'child') ? ($input[$field] ?? null) : null;
        }

        return $row;
    }

    /** @return array<string, mixed> */
    private function inputOf(Dependant $d): array
    {
        return ['display_name' => $d->display_name, 'type' => $d->type, 'date_of_birth' => $d->date_of_birth->format('Y-m-d'),
            'is_disabled' => $d->is_disabled, 'is_unmarried' => $d->is_unmarried, 'education_level' => $d->education_level,
            'relief_shared' => $d->relief_shared, 'own_income_above_relief' => $d->own_income_above_relief];
    }

    /** @param array<string, mixed> $values @param array<string, mixed> $extra */
    private function nextVersion(Dependant $current, array $values, string $actorId, CarbonImmutable $at, array $extra = []): Dependant
    {
        return $this->store->saveDependantRow($values + $extra + [
            'row_id' => (string) Str::uuid7(),
            'dependant_id' => $current->dependant_id,
            'person_key' => $current->person_key,
            'version_no' => $current->version_no + 1,
            'profile_id' => $current->profile_id,
            'created_at' => $at, 'created_by' => $actorId,
            'updated_at' => $at, 'updated_by' => $actorId,
        ]);
    }

    private function current(string $profileId, string $dependantId): ?Dependant
    {
        return Dependant::query()
            ->where('profile_id', $profileId)->where('dependant_id', $dependantId)
            ->where('is_current', true)->whereNull('deleted_at')->first();
    }

    private function count(string $profileId): int
    {
        return Dependant::query()->where('profile_id', $profileId)->where('is_current', true)->whereNull('deleted_at')->count();
    }
}
