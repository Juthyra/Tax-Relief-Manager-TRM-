<?php

namespace App\Services\Profile;

use App\Models\Dependant;
use App\Models\TaxpayerProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Server side of saving profile and dependant version rows (SRS-F0-08, SRS-F0-17, SD-F0-17).
 *
 * - Idempotent by row_id: a retried row is stored once.
 * - Refuses a row_id that is not a UUID v7, and a profile_id that is not the UUID v5 of its user and year.
 * - When (profile_id, version_no) is taken, the row goes to the next free version_no; stored rows are never renumbered.
 * - The row with the later client edit time (updated_at) is the current one.
 *
 * Not here yet: the lock of a filed YA (SRS-F0-10, needs F1's UserTaxYear) and the field checks of SRS-F0-06/07.
 */
final class ProfileStore
{
    private const PROFILE_COLUMNS = [
        'row_id', 'profile_id', 'version_no', 'user_id', 'year', 'copied_from_year', 'state',
        'residency_status', 'marital_status', 'spouse_has_income', 'spouse_is_disabled', 'pays_alimony',
        'is_disabled', 'joint_assessment', 'has_first_home', 'first_home_spa_date', 'first_home_price_sen',
        'dependants_confirmed', 'spouse_foreign_income_above_limit', 'is_pensionable_public_servant',
        'first_home_earns_income', 'deleted_at', 'deleted_by', 'created_at', 'created_by', 'updated_at', 'updated_by',
    ];

    private const DEPENDANT_COLUMNS = [
        'row_id', 'dependant_id', 'version_no', 'profile_id', 'person_key', 'display_name', 'type',
        'date_of_birth', 'is_disabled', 'is_unmarried', 'education_level', 'relief_shared',
        'own_income_above_relief', 'deleted_at', 'deleted_by', 'created_at', 'created_by', 'updated_at', 'updated_by',
    ];

    /** @param array<string, mixed> $row */
    public function saveProfileRow(array $row): TaxpayerProfile
    {
        $row = $this->only($row, self::PROFILE_COLUMNS);
        $this->requireKeys($row, ['row_id', 'profile_id', 'version_no', 'user_id', 'year', 'created_by', 'updated_by', 'updated_at']);

        $this->requireV7($row['row_id']);

        if ($row['profile_id'] !== ProfileIds::profileId((string) $row['user_id'], (int) $row['year'])) {
            throw new RowRejected('profile_id is not the UUID v5 of the user and the year.');
        }

        $residency = $row['residency_status'] ?? null;
        if ($residency === 'non_resident') {
            throw new RowRejected('R1 supports resident individuals only (SD-F0-04).');
        }
        if ($residency !== null && $residency !== 'resident') {
            throw new RowRejected('residency_status must be resident.');
        }

        return $this->insertVersion(TaxpayerProfile::class, 'profile_id', $row);
    }

    /** @param array<string, mixed> $row */
    public function saveDependantRow(array $row): Dependant
    {
        $row = $this->only($row, self::DEPENDANT_COLUMNS);
        $this->requireKeys($row, ['row_id', 'dependant_id', 'version_no', 'profile_id', 'person_key', 'created_by', 'updated_by', 'updated_at']);

        $this->requireV7($row['row_id']);

        if (! ProfileIds::isValidDependantId($row['dependant_id'])) {
            throw new RowRejected('dependant_id must be a UUID v5 (copy) or a UUID v7 (added).');
        }

        return $this->insertVersion(Dependant::class, 'dependant_id', $row);
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @param  array<string, mixed>  $row
     * @return T
     */
    private function insertVersion(string $model, string $idColumn, array $row): Model
    {
        return DB::transaction(function () use ($model, $idColumn, $row) {
            $existing = $model::query()->find($row['row_id']);
            if ($existing !== null) {
                return $existing; // retried save: stored once
            }

            // Lock the rows of this id so two syncs of the same profile queue up.
            $siblings = $model::query()->where($idColumn, $row[$idColumn])->lockForUpdate()->get();

            $versionNo = (int) $row['version_no'];
            if ($siblings->contains('version_no', $versionNo)) {
                $versionNo = (int) $siblings->max('version_no') + 1;
            }

            $current = $siblings->firstWhere('is_current', true);
            $editedAt = CarbonImmutable::parse($row['updated_at']);
            // A tie goes to the row that arrives with the higher version_no, so two saves in the same instant still end on the latest one.
            $becomesCurrent = $current === null || $editedAt->greaterThanOrEqualTo($current->updated_at);

            if ($becomesCurrent && $current !== null) {
                $model::query()->whereKey($current->getKey())->update(['is_current' => false]);
            }

            $created = new $model;
            $created->forceFill($row + ['created_at' => $row['updated_at']]);
            $created->version_no = $versionNo;
            $created->is_current = $becomesCurrent;
            $created->save();

            return $created;
        });
    }

    private function requireV7(mixed $rowId): void
    {
        if (! ProfileIds::isUuidV7($rowId)) {
            throw new RowRejected('row_id must be a UUID v7.');
        }
    }

    /** @param array<string, mixed> $row @param list<string> $keys */
    private function requireKeys(array $row, array $keys): void
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $row) || $row[$key] === null) {
                throw new RowRejected("{$key} is required.");
            }
        }
    }

    /** @param array<string, mixed> $row @param list<string> $columns @return array<string, mixed> */
    private function only(array $row, array $columns): array
    {
        return array_intersect_key($row, array_flip($columns));
    }
}
