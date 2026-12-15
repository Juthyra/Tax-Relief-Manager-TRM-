<?php

namespace Tests\Feature;

use App\Models\Dependant;
use App\Models\User;
use App\Services\Profile\DependantService;
use App\Services\Profile\ProfileGate;
use App\Services\Profile\ProfileIds;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Block 5 of F0: dependants. SRS-F0-07, SD-F0-06, SD-F0-13. Test data only (Aisyah and her three children, B3.2).
 */
class DependantsTest extends TestCase
{
    use RefreshDatabase;

    private DependantService $service;

    private User $aisyah;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DependantService;
        $this->aisyah = User::factory()->create(['name' => 'Aisyah']);
        $this->today = CarbonImmutable::parse('2026-11-13 10:00:00'); // "today" of the specification examples
    }

    /** @param array<string, mixed> $over @return array<string, mixed> */
    private function child(array $over = []): array
    {
        return $over + [
            'display_name' => 'Aina', 'type' => 'child', 'date_of_birth' => '2010-03-15',
            'is_disabled' => false, 'is_unmarried' => true, 'education_level' => 'school',
            'relief_shared' => false, 'own_income_above_relief' => false,
        ];
    }

    /** @param array<string, mixed> $input */
    private function add(array $input, int $year = 2026): array
    {
        return $this->service->add($this->aisyah->id, $year, $input, $this->aisyah->id, $this->today);
    }

    // TC-F0-05
    public function test_bad_dates_empty_nickname_and_the_21st_dependant_are_errors_and_nothing_is_saved(): void
    {
        $this->assertArrayHasKey('date_of_birth', $this->add($this->child(['date_of_birth' => '1900-01-01']))['errors']);   // more than 120 years ago
        $this->assertArrayHasKey('date_of_birth', $this->add($this->child(['date_of_birth' => '2026-11-14']))['errors']);   // future
        $this->assertArrayHasKey('date_of_birth', $this->add($this->child(['date_of_birth' => '2010-02-30']))['errors']);   // invalid
        $this->assertArrayHasKey('display_name', $this->add($this->child(['display_name' => '']))['errors']);
        $this->assertArrayHasKey('display_name', $this->add($this->child(['display_name' => str_repeat('a', 51)]))['errors']);
        $this->assertArrayHasKey('type', $this->add($this->child(['type' => 'pet']))['errors']);
        $this->assertSame(0, Dependant::count());

        foreach (range(1, 20) as $n) {
            $this->assertTrue($this->add($this->child(['display_name' => "Anak {$n}"]))['saved']);
        }
        $r = $this->add($this->child(['display_name' => 'Anak 21']));
        $this->assertFalse($r['saved']);
        $this->assertSame('A YA can have at most 20 dependants.', $r['errors']['limit']);
        $this->assertSame(20, Dependant::count());

        // the limit is per YA
        $this->assertTrue($this->add($this->child(), 2027)['saved']);
    }

    // the edge of the 120 years and of "today"
    public function test_date_of_birth_edges(): void
    {
        $this->assertTrue($this->add($this->child(['date_of_birth' => '2026-11-13']))['saved']);                 // born today
        $this->assertTrue($this->add($this->child(['date_of_birth' => '1906-11-13', 'display_name' => 'Nenek', 'type' => 'parent']))['saved']); // exactly 120 years
        $this->assertArrayHasKey('date_of_birth', $this->add($this->child(['date_of_birth' => '1906-11-12']))['errors']);
    }

    // TC-F0-06: the ages of B3.2 (the R20 amount itself belongs to F2)
    public function test_ages_at_the_end_of_the_ya(): void
    {
        $children = ['Aina' => '2010-03-15', 'Hakim' => '2008-12-31', 'Zara' => '2009-01-01'];
        $expected = [ // YA 2026, 2027, 2028
            'Aina' => [16, 17, 18], 'Hakim' => [18, 19, 20], 'Zara' => [17, 18, 19],
        ];

        foreach ($children as $name => $dob) {
            foreach ([2026, 2027, 2028] as $i => $year) {
                $this->assertSame($expected[$name][$i], DependantService::ageAtYaEnd($dob, $year), "{$name} in YA {$year}");
            }
        }

        // R20 asks for under 18 on the reference date: Aina and Zara in YA 2026, Aina in YA 2027, nobody in YA 2028
        $under18 = fn (int $year) => array_keys(array_filter($children, fn ($dob) => DependantService::ageAtYaEnd($dob, $year) < 18));
        $this->assertSame(['Aina', 'Zara'], $under18(2026));
        $this->assertSame(['Aina'], $under18(2027));
        $this->assertSame([], $under18(2028));
    }

    public function test_cards_show_age_and_completeness(): void
    {
        $this->add($this->child());
        $this->add($this->child(['display_name' => 'Zara', 'date_of_birth' => '2009-01-01', 'is_unmarried' => null]));

        $cards = $this->service->list($this->aisyah->id, 2026);

        $this->assertSame(['Zara', 'Aina'], array_map(fn ($c) => $c['dependant']->display_name, $cards)); // oldest first
        $this->assertSame('Age at 31/12/2026: 17', $cards[0]['age_label']);
        $this->assertSame('Incomplete', $cards[0]['status']);   // is_unmarried is open
        $this->assertSame('Age at 31/12/2026: 16', $cards[1]['age_label']);
        $this->assertSame('Complete', $cards[1]['status']);
    }

    // SRS-F0-07 point 2: a parent has no child-only fields
    public function test_a_parent_has_no_child_only_fields_and_is_complete_with_disability_answered(): void
    {
        $r = $this->add($this->child(['display_name' => 'Ayah', 'type' => 'parent', 'date_of_birth' => '1960-05-05']));

        $this->assertTrue($r['saved']);
        $this->assertNull($r['dependant']->is_unmarried);
        $this->assertNull($r['dependant']->education_level);
        $this->assertNull($r['dependant']->relief_shared);
        $this->assertTrue(ProfileGate::dependantIsComplete($r['dependant']));
        $this->assertArrayHasKey('education_level', $this->add($this->child(['education_level' => 'phd']))['errors']);
    }

    // SRS-F0-08 point 2, SRS-F0-07 point 5
    public function test_a_change_is_a_new_version_with_the_same_ids_and_no_change_writes_nothing(): void
    {
        $added = $this->add($this->child())['dependant'];

        $r = $this->service->update($this->aisyah->id, 2026, $added->dependant_id, ['education_level' => 'diploma_or_above_my'], $this->aisyah->id, $this->today->addDay());

        $this->assertTrue($r['saved']);
        $this->assertSame(2, $r['dependant']->version_no);
        $this->assertSame($added->dependant_id, $r['dependant']->dependant_id);
        $this->assertSame($added->person_key, $r['dependant']->person_key);
        $this->assertNotSame($added->row_id, $r['dependant']->row_id);
        $this->assertTrue($r['dependant']->is_current);
        $this->assertFalse($added->fresh()->is_current);
        $this->assertSame('school', $added->fresh()->education_level);   // the old version is kept as it was

        $same = $this->service->update($this->aisyah->id, 2026, $added->dependant_id, ['education_level' => 'diploma_or_above_my'], $this->aisyah->id, $this->today->addDays(2));
        $this->assertFalse($same['saved']);
        $this->assertSame(2, Dependant::count());

        $bad = $this->service->update($this->aisyah->id, 2026, $added->dependant_id, ['date_of_birth' => '2999-01-01'], $this->aisyah->id);
        $this->assertArrayHasKey('date_of_birth', $bad['errors']);
        $this->assertSame(2, Dependant::count());
    }

    // SRS-F0-07 point 5: adding, changing or removing does not reset a confirmed list
    public function test_dependants_do_not_touch_the_profile_rows(): void
    {
        $this->add($this->child());

        $this->assertSame(0, \App\Models\TaxpayerProfile::count());
    }

    // SRS-F0-07 point 6, SD-F0-13
    public function test_removal_is_soft_and_only_in_this_ya(): void
    {
        $in2026 = $this->add($this->child())['dependant'];
        $in2027 = $this->add($this->child(), 2027)['dependant'];

        $r = $this->service->remove($this->aisyah->id, 2026, $in2026->dependant_id, $this->aisyah->id, $this->today->addDay());

        $this->assertTrue($r['saved']);
        $this->assertNotNull($r['dependant']->deleted_at);
        $this->assertSame($this->aisyah->id, $r['dependant']->deleted_by);
        $this->assertSame([], $this->service->list($this->aisyah->id, 2026));          // not offered any more
        $this->assertCount(1, $this->service->list($this->aisyah->id, 2027));         // the other YA keeps it
        $this->assertNull($in2027->fresh()->deleted_at);
        $this->assertSame(3, Dependant::count());                                      // nothing was deleted from the table
        $this->assertTrue(Dependant::where('dependant_id', $in2026->dependant_id)->where('version_no', 1)->exists());

        // a removed dependant cannot be changed or removed again
        $this->assertArrayHasKey('dependant', $this->service->remove($this->aisyah->id, 2026, $in2026->dependant_id, $this->aisyah->id)['errors']);
        $this->assertArrayHasKey('dependant', $this->service->update($this->aisyah->id, 2026, $in2026->dependant_id, ['display_name' => 'X'], $this->aisyah->id)['errors']);
    }

    public function test_a_removed_dependant_frees_a_place_under_the_limit(): void
    {
        $first = $this->add($this->child(['display_name' => 'Anak 1']))['dependant'];
        foreach (range(2, 20) as $n) {
            $this->add($this->child(['display_name' => "Anak {$n}"]));
        }
        $this->assertFalse($this->add($this->child())['saved']);

        $this->service->remove($this->aisyah->id, 2026, $first->dependant_id, $this->aisyah->id);

        $this->assertTrue($this->add($this->child(['display_name' => 'Anak baru']))['saved']);
    }

    // the gate reads the same rows (SRS-F0-03 point 1)
    public function test_an_incomplete_dependant_keeps_dependants_open_in_the_gate(): void
    {
        $this->add($this->child(['relief_shared' => null, 'own_income_above_relief' => null]));

        $this->assertFalse(ProfileGate::dependantsComplete(ProfileIds::profileId($this->aisyah->id, 2026)));
    }
}
