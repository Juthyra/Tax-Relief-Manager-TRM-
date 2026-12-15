<?php

namespace Tests\Feature;

use App\Models\Dependant;
use App\Models\HouseholdLink;
use App\Models\TaxpayerProfile;
use App\Models\User;
use App\Services\Profile\ProfileIds;
use App\Services\Profile\ProfileStore;
use App\Services\Profile\RowRejected;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Data layer of F0: ERD-F0 v1.1 and SRS-F0-08, SRS-F0-17, SD-F0-15 to SD-F0-20.
 * Test data only. Aisyah is the test family of the documents.
 */
class ProfileDataModelTest extends TestCase
{
    use RefreshDatabase;

    private ProfileStore $store;

    private User $aisyah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = new ProfileStore;
        $this->aisyah = User::factory()->create(['name' => 'Aisyah']);
    }

    /** @param array<string, mixed> $over */
    private function profileRow(array $over = []): array
    {
        $year = $over['year'] ?? 2026;

        return $over + [
            'row_id' => (string) Str::uuid7(),
            'profile_id' => ProfileIds::profileId($this->aisyah->id, $year),
            'version_no' => 1,
            'user_id' => $this->aisyah->id,
            'year' => $year,
            'state' => 'active',
            'residency_status' => 'resident',
            'marital_status' => 'single',
            'updated_at' => '2026-12-08 10:00:00',
            'created_by' => $this->aisyah->id,
            'updated_by' => $this->aisyah->id,
        ];
    }

    /** @param array<string, mixed> $over */
    private function dependantRow(string $profileId, array $over = []): array
    {
        $personKey = (string) Str::uuid7();

        return $over + [
            'row_id' => (string) Str::uuid7(),
            'dependant_id' => (string) Str::uuid7(),
            'version_no' => 1,
            'profile_id' => $profileId,
            'person_key' => $personKey,
            'display_name' => 'Adik',
            'type' => 'child',
            'date_of_birth' => '2010-05-01',
            'updated_at' => '2026-12-08 10:00:00',
            'created_by' => $this->aisyah->id,
            'updated_by' => $this->aisyah->id,
        ];
    }

    // ERD-F0 rule 13, SD-F5-20
    public function test_reserved_system_user_is_seeded_without_credential(): void
    {
        $system = User::find(User::SYSTEM_ID);

        $this->assertNotNull($system);
        $this->assertSame('system', $system->role);
        $this->assertSame('disabled', $system->status);
        $this->assertNull($system->password);
        $this->assertTrue(ProfileIds::isUuidV7($system->id));
    }

    // ADR-004 item 3
    public function test_users_get_a_uuid_v7_primary_key(): void
    {
        $this->assertTrue(ProfileIds::isUuidV7($this->aisyah->id));
    }

    // TC-F0-29 (a) to (d), SD-F0-17
    public function test_server_checks_profile_and_row_ids(): void
    {
        // (a) UUID v5 profile_id, UUID v7 row_id: stored
        $stored = $this->store->saveProfileRow($this->profileRow());
        $this->assertSame(1, $stored->version_no);
        $this->assertTrue(ProfileIds::isUuidV7($stored->row_id));

        // (b) UUID v5 of another year: refused
        try {
            $this->store->saveProfileRow($this->profileRow([
                'year' => 2027,
                'profile_id' => ProfileIds::profileId($this->aisyah->id, 2026),
            ]));
            $this->fail('A profile_id of another year must be refused.');
        } catch (RowRejected) {
            $this->addToAssertionCount(1);
        }

        // (c) random UUID v4 as profile_id: refused
        $this->assertRejected(fn () => $this->store->saveProfileRow($this->profileRow([
            'year' => 2028, 'profile_id' => (string) Str::uuid(),
        ])));

        // (d) a Dependant row whose row_id is a UUID v5: refused
        $this->assertRejected(fn () => $this->store->saveDependantRow($this->dependantRow(
            $stored->profile_id,
            ['row_id' => ProfileIds::copiedDependantId($stored->profile_id, (string) Str::uuid7())],
        )));

        // a row_id that is a UUID v4 is refused as well
        $this->assertRejected(fn () => $this->store->saveProfileRow($this->profileRow([
            'year' => 2029, 'row_id' => (string) Str::uuid(),
        ])));

        $this->assertSame(1, TaxpayerProfile::count());
        $this->assertSame(0, Dependant::count());
    }

    // TC-F0-29: the same row_id sent twice is stored once
    public function test_same_row_id_is_stored_once(): void
    {
        $row = $this->profileRow();
        $this->store->saveProfileRow($row);
        $again = $this->store->saveProfileRow($row);

        $this->assertSame(1, TaxpayerProfile::count());
        $this->assertSame($row['row_id'], $again->row_id);
    }

    // SRS-F0-08 point 1: a normal next version moves is_current
    public function test_next_version_becomes_current_and_old_row_is_kept(): void
    {
        $v1 = $this->store->saveProfileRow($this->profileRow());
        $v2 = $this->store->saveProfileRow($this->profileRow([
            'version_no' => 2, 'marital_status' => 'married', 'updated_at' => '2026-12-08 11:00:00',
        ]));

        $this->assertTrue($v2->fresh()->is_current);
        $this->assertFalse($v1->fresh()->is_current);
        $this->assertSame(1, TaxpayerProfile::where('is_current', true)->count());
        $this->assertSame('single', $v1->fresh()->marital_status); // nothing updated in place
    }

    // Two saves with the same client time: the later version is current (a tie must not leave the older row current)
    public function test_next_version_with_the_same_client_time_becomes_current(): void
    {
        $v1 = $this->store->saveProfileRow($this->profileRow(['updated_at' => '2026-12-08 10:00:00']));
        $v2 = $this->store->saveProfileRow($this->profileRow(['version_no' => 2, 'marital_status' => 'married', 'updated_at' => '2026-12-08 10:00:00']));

        $this->assertTrue($v2->fresh()->is_current);
        $this->assertFalse($v1->fresh()->is_current);
        $this->assertSame(1, TaxpayerProfile::where('is_current', true)->count());
    }

    // TC-F0-30, SD-F0-17: two devices send version 5; the later client edit time is current
    public function test_version_clash_takes_next_free_number_and_later_edit_wins(): void
    {
        foreach (range(1, 4) as $n) {
            $this->store->saveProfileRow($this->profileRow([
                'version_no' => $n, 'updated_at' => "2026-12-01 0{$n}:00:00",
            ]));
        }

        $first = $this->store->saveProfileRow($this->profileRow([
            'version_no' => 5, 'is_disabled' => true, 'updated_at' => '2026-12-08 09:00:00',
        ]));
        // second device, version 5 too, but edited earlier on the client
        $second = $this->store->saveProfileRow($this->profileRow([
            'version_no' => 5, 'pays_alimony' => false, 'updated_at' => '2026-12-08 08:00:00',
        ]));

        $this->assertSame(5, $first->fresh()->version_no);
        $this->assertSame(6, $second->fresh()->version_no);
        $this->assertTrue($first->fresh()->is_current);   // later client edit time
        $this->assertFalse($second->fresh()->is_current);
        $this->assertSame(1, TaxpayerProfile::where('is_current', true)->count());

        // a third row edited later than both takes over, stored rows keep their numbers
        $third = $this->store->saveProfileRow($this->profileRow([
            'version_no' => 5, 'updated_at' => '2026-12-08 12:00:00',
        ]));
        $this->assertSame(7, $third->fresh()->version_no);
        $this->assertTrue($third->fresh()->is_current);
        $this->assertSame(5, $first->fresh()->version_no);
        $this->assertSame(6, $second->fresh()->version_no);
    }

    public function test_dependant_clash_uses_the_same_rule(): void
    {
        $profileId = ProfileIds::profileId($this->aisyah->id, 2026);
        $dependantId = (string) Str::uuid7();
        $personKey = (string) Str::uuid7();

        $a = $this->store->saveDependantRow($this->dependantRow($profileId, [
            'dependant_id' => $dependantId, 'person_key' => $personKey, 'updated_at' => '2026-12-08 09:00:00',
        ]));
        $b = $this->store->saveDependantRow($this->dependantRow($profileId, [
            'dependant_id' => $dependantId, 'person_key' => $personKey, 'display_name' => 'Adik B',
            'updated_at' => '2026-12-08 10:00:00',
        ]));

        $this->assertSame(1, $a->fresh()->version_no);
        $this->assertSame(2, $b->fresh()->version_no);
        $this->assertTrue($b->fresh()->is_current);
        $this->assertFalse($a->fresh()->is_current);
    }

    // SD-F0-15: the dependant of a copy has a UUID v5 dependant_id
    public function test_copied_dependant_id_is_v5_and_stable(): void
    {
        $profileId = ProfileIds::profileId($this->aisyah->id, 2027);
        $personKey = (string) Str::uuid7();
        $id = ProfileIds::copiedDependantId($profileId, $personKey);

        $this->assertTrue(ProfileIds::isUuidV5($id));
        $this->assertSame($id, ProfileIds::copiedDependantId($profileId, $personKey));
        $this->assertNotSame($id, ProfileIds::copiedDependantId(ProfileIds::profileId($this->aisyah->id, 2028), $personKey));

        $row = $this->store->saveDependantRow($this->dependantRow($profileId, ['dependant_id' => $id, 'person_key' => $personKey]));
        $this->assertSame($id, $row->dependant_id);
    }

    // TC-F0-33, SD-F0-04, SD-F0-18
    public function test_residency_status_rules(): void
    {
        $this->store->saveProfileRow($this->profileRow());

        // non_resident: refused by the app in R1
        $this->assertRejected(fn () => $this->store->saveProfileRow($this->profileRow([
            'year' => 2027, 'residency_status' => 'non_resident',
        ])));

        // "yes": refused by validation ...
        $this->assertRejected(fn () => $this->store->saveProfileRow($this->profileRow([
            'year' => 2028, 'residency_status' => 'yes',
        ])));

        // ... and by the check constraint of the database
        $this->expectException(QueryException::class);
        $this->insertRaw('taxpayer_profiles', $this->rawProfile(['year' => 2028, 'residency_status' => 'yes']));
    }

    // ERD-F0 rule 12
    public function test_check_constraints_refuse_values_outside_the_lists(): void
    {
        foreach ([
            ['marital_status' => 'engaged'],
            ['state' => 'locked'],
            ['first_home_price_sen' => 0],
            ['version_no' => 0],
        ] as $bad) {
            try {
                $this->insertRaw('taxpayer_profiles', $this->rawProfile($bad));
                $this->fail('Expected a constraint error for '.json_encode($bad));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // ERD-F0 rule 1
    public function test_database_allows_one_current_profile_per_user_and_year(): void
    {
        $this->insertRaw('taxpayer_profiles', $this->rawProfile(['version_no' => 1]));

        $this->expectException(QueryException::class);
        // different profile_id and version, same user and year, both current
        $this->insertRaw('taxpayer_profiles', $this->rawProfile(['profile_id' => (string) Str::uuid()]));
    }

    // ERD-F0 rule 2, SD-F0-06
    public function test_dependant_constraints(): void
    {
        $profileId = ProfileIds::profileId($this->aisyah->id, 2026);
        $personKey = (string) Str::uuid7();
        $this->store->saveDependantRow($this->dependantRow($profileId, ['person_key' => $personKey]));

        // a second current row for the same person
        try {
            $this->store->saveDependantRow($this->dependantRow($profileId, ['person_key' => $personKey, 'updated_at' => '2026-12-08 09:00:00']));
            $this->fail('A second current row for one person must be refused.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        foreach ([['display_name' => ''], ['display_name' => str_repeat('a', 51)], ['type' => 'pet'], ['education_level' => 'phd']] as $bad) {
            try {
                $this->insertRaw('dependants', $this->rawDependant($profileId, $bad));
                $this->fail('Expected a constraint error for '.json_encode($bad));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // TC-F0-31, SD-F0-20, DA-30
    public function test_household_link_allows_one_current_row_per_pair(): void
    {
        $partner = User::factory()->create();
        $base = [
            'user_id' => $this->aisyah->id, 'linked_user_id' => $partner->id, 'relationship' => 'spouse',
            'created_by' => $this->aisyah->id, 'updated_by' => $this->aisyah->id,
        ];

        $first = HouseholdLink::create($base);
        $this->assertTrue(ProfileIds::isUuidV7($first->row_id));

        try {
            DB::transaction(fn () => HouseholdLink::create($base)); // savepoint keeps the test transaction usable
            $this->fail('A second current link for the pair must be refused.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        // a new version: old row is no longer current, new row has version_no + 1
        $first->forceFill(['is_current' => false])->save();
        $v2 = HouseholdLink::create($base + ['version_no' => 2]);

        $this->assertSame(2, $v2->version_no);
        $this->assertSame(1, HouseholdLink::where('is_current', true)->count());
        $this->assertSame(2, HouseholdLink::count()); // versions are kept
    }

    public function test_profile_ids_are_deterministic_per_user_and_year(): void
    {
        $a = ProfileIds::profileId($this->aisyah->id, 2026);

        $this->assertTrue(ProfileIds::isUuidV5($a));
        $this->assertSame($a, ProfileIds::profileId($this->aisyah->id, 2026));
        $this->assertNotSame($a, ProfileIds::profileId($this->aisyah->id, 2027));
        $this->assertNotSame($a, ProfileIds::profileId((string) Str::uuid7(), 2026));
        $this->assertFalse(ProfileIds::isUuidV7($a));
        $this->assertFalse(ProfileIds::isUuidV7('not-a-uuid'));
        $this->assertFalse(ProfileIds::isUuidV7(null));
        $this->assertFalse(ProfileIds::isUuidV7((string) Str::uuid())); // v4
    }

    private function assertRejected(callable $call): void
    {
        try {
            $call();
            $this->fail('The row must be refused.');
        } catch (RowRejected) {
            $this->addToAssertionCount(1);
        }
    }

    /** @param array<string, mixed> $over */
    private function rawProfile(array $over = []): array
    {
        $now = Carbon::now();

        return $over + [
            'row_id' => (string) Str::uuid7(),
            'profile_id' => ProfileIds::profileId($this->aisyah->id, 2028),
            'version_no' => 1,
            'user_id' => $this->aisyah->id,
            'year' => 2028,
            'state' => 'draft',
            'is_current' => true,
            'created_at' => $now, 'updated_at' => $now,
            'created_by' => $this->aisyah->id, 'updated_by' => $this->aisyah->id,
        ];
    }

    /** @param array<string, mixed> $over */
    private function rawDependant(string $profileId, array $over = []): array
    {
        $now = Carbon::now();

        return $over + [
            'row_id' => (string) Str::uuid7(),
            'dependant_id' => (string) Str::uuid7(),
            'version_no' => 1,
            'profile_id' => $profileId,
            'person_key' => (string) Str::uuid7(),
            'display_name' => 'Adik',
            'type' => 'child',
            'date_of_birth' => '2010-05-01',
            'is_current' => true,
            'created_at' => $now, 'updated_at' => $now,
            'created_by' => $this->aisyah->id, 'updated_by' => $this->aisyah->id,
        ];
    }

    /** @param array<string, mixed> $row */
    private function insertRaw(string $table, array $row): void
    {
        // Each insert runs in its own savepoint so a refused row does not abort the test transaction.
        DB::transaction(fn () => DB::table($table)->insert($row));
    }
}
