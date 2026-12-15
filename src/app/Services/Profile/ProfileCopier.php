<?php

namespace App\Services\Profile;

use App\Contracts\RuleSetYears;
use App\Events\ProfileChanged;
use App\Models\Dependant;
use App\Models\TaxpayerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Profile of a new YA (SRS-F0-04, SD-F0-01, SD-F0-02, SD-F0-19).
 * A YA gets a profile when a feature first opens it: a draft copy of the nearest earlier YA that has one
 * (or the nearest later one). It is a system action (SYSTEM user), never copies over an existing row, and
 * creates nothing for a YA that has no rule set.
 */
final class ProfileCopier
{
    public function __construct(
        private readonly RuleSetYears $ruleYears,
        private readonly ProfileStore $store = new ProfileStore,
    ) {}

    /**
     * @return array{created: bool, profile: ?TaxpayerProfile, copied_from: ?int, notice: ?string}
     *                                                                                             profile is null when the YA has no rule set, or the user has no profile at all (the guided creation starts, SRS-F0-01)
     */
    public function ensure(string $userId, int $year, ?CarbonImmutable $at = null): array
    {
        $at ??= CarbonImmutable::now('UTC');

        if (! $this->ruleYears->has($year)) {
            return ['created' => false, 'profile' => null, 'copied_from' => null, 'notice' => null]; // SD-F0-19
        }

        $existing = $this->currentRow($userId, $year);
        if ($existing !== null) {
            return ['created' => false, 'profile' => $existing, 'copied_from' => $existing->copied_from_year, 'notice' => self::notice($existing)];
        }

        $source = $this->source($userId, $year);
        if ($source === null) {
            return ['created' => false, 'profile' => null, 'copied_from' => null, 'notice' => null];
        }

        $profile = DB::transaction(function () use ($userId, $year, $source, $at) {
            $profileId = ProfileIds::profileId($userId, $year);
            $facts = ProfileGate::factsOf($source);
            $facts['dependants_confirmed'] = false;          // the user must look at the dependants again (SD-F0-02)

            $new = $this->store->saveProfileRow($facts + [
                'row_id' => (string) Str::uuid7(),
                'profile_id' => $profileId,
                'version_no' => 1,
                'user_id' => $userId,
                'year' => $year,
                'copied_from_year' => $source->year,
                'state' => 'draft',
                'joint_assessment' => $source->joint_assessment,
                'created_at' => $at, 'created_by' => User::SYSTEM_ID,
                'updated_at' => $at, 'updated_by' => User::SYSTEM_ID,
            ]);

            // Every current dependant that has not been removed, with a new row_id and dependant_id and the same person_key.
            Dependant::query()
                ->where('profile_id', $source->profile_id)->where('is_current', true)->whereNull('deleted_at')
                ->orderBy('date_of_birth')->get()
                ->each(function (Dependant $d) use ($profileId, $at) {
                    $this->store->saveDependantRow([
                        'row_id' => (string) Str::uuid7(),
                        'dependant_id' => ProfileIds::copiedDependantId($profileId, $d->person_key),
                        'version_no' => 1,
                        'profile_id' => $profileId,
                        'person_key' => $d->person_key,
                        'display_name' => $d->display_name, 'type' => $d->type,
                        'date_of_birth' => $d->date_of_birth->format('Y-m-d'),
                        'is_disabled' => $d->is_disabled, 'is_unmarried' => $d->is_unmarried,
                        'education_level' => $d->education_level, 'relief_shared' => $d->relief_shared,
                        'own_income_above_relief' => $d->own_income_above_relief,
                        'created_at' => $at, 'created_by' => User::SYSTEM_ID,
                        'updated_at' => $at, 'updated_by' => User::SYSTEM_ID,
                    ]);
                });

            return $new;
        });

        event(new ProfileChanged($year, $profile->profile_id, $profile->version_no));

        return ['created' => true, 'profile' => $profile, 'copied_from' => $source->year, 'notice' => self::notice($profile)];
    }

    /** The notice of SRS-F0-04 point 4, shown while a copied profile is still a draft. */
    public static function notice(TaxpayerProfile $profile): ?string
    {
        if ($profile->state !== 'draft' || $profile->copied_from_year === null) {
            return null;
        }

        return "Profile for YA {$profile->year} was copied from YA {$profile->copied_from_year} on "
            .CarbonImmutable::parse($profile->created_at)->format('d/m/Y').'. Check it.';
    }

    /** The nearest earlier YA that has a profile; if none, the nearest later one (SRS-F0-04 point 2). */
    private function source(string $userId, int $year): ?TaxpayerProfile
    {
        $base = TaxpayerProfile::query()->where('user_id', $userId)->where('is_current', true)->whereNull('deleted_at');

        return (clone $base)->where('year', '<', $year)->orderByDesc('year')->first()
            ?? (clone $base)->where('year', '>', $year)->orderBy('year')->first();
    }

    private function currentRow(string $userId, int $year): ?TaxpayerProfile
    {
        return TaxpayerProfile::query()
            ->where('user_id', $userId)->where('year', $year)->where('is_current', true)->whereNull('deleted_at')->first();
    }
}
