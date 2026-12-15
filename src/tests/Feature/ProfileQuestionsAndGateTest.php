<?php

namespace Tests\Feature;

use App\Models\Dependant;
use App\Models\TaxpayerProfile;
use App\Models\User;
use App\Services\Profile\ProfileGate;
use App\Services\Profile\ProfileIds;
use App\Services\Profile\ProfileIncomplete;
use App\Services\Profile\ProfileService;
use App\Services\Profile\ProfileStore;
use App\Services\Profile\ProfileValidator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Block 2 and 3 of F0: questions, validation, completeness and the gate.
 * SRS-F0-02, SRS-F0-03, SRS-F0-06. Test data only (Aisyah).
 */
class ProfileQuestionsAndGateTest extends TestCase
{
    use RefreshDatabase;

    private ProfileService $service;

    private ProfileGate $gate;

    private User $aisyah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProfileService;
        $this->gate = new ProfileGate;
        $this->aisyah = User::factory()->create(['name' => 'Aisyah']);
    }

    /** @param array<string, mixed> $changes @return array<string, mixed> */
    private function save(array $changes, int $year = 2026, ?string $at = null): array
    {
        return $this->service->saveAnswers($this->aisyah->id, $year, $changes, $this->aisyah->id, $at ? CarbonImmutable::parse($at) : null);
    }

    private function addChild(int $year = 2026, array $over = []): Dependant
    {
        $profileId = ProfileIds::profileId($this->aisyah->id, $year);

        return (new ProfileStore)->saveDependantRow($over + [
            'row_id' => (string) Str::uuid7(),
            'dependant_id' => (string) Str::uuid7(),
            'version_no' => 1,
            'profile_id' => $profileId,
            'person_key' => (string) Str::uuid7(),
            'display_name' => 'Aina',
            'type' => 'child',
            'date_of_birth' => '2010-03-15',
            'is_disabled' => false, 'is_unmarried' => true, 'education_level' => 'school',
            'relief_shared' => false, 'own_income_above_relief' => false,
            'updated_at' => '2026-12-08 10:00:00',
            'created_by' => $this->aisyah->id, 'updated_by' => $this->aisyah->id,
        ]);
    }

    // TC-F0-01, SRS-F0-02 point 4
    public function test_residency_no_is_refused_and_yes_is_accepted(): void
    {
        $no = $this->save(['residency_status' => 'non_resident']);
        $this->assertFalse($no['saved']);
        $this->assertSame('R1 supports resident individuals only. Non-resident tax is not included.', $no['errors']['residency_status']);
        $this->assertSame(0, TaxpayerProfile::count());

        $yes = $this->save(['residency_status' => 'resident']);
        $this->assertTrue($yes['saved']);
        $this->assertSame('resident', $yes['profile']->residency_status);
        $this->assertSame(1, $yes['profile']->version_no);
    }

    // TC-F0-02: Q1 Yes and Q2 single leave "2 of 6 answered, 33%"; the gate names the first open question Q6
    public function test_two_of_six_answered_and_next_question(): void
    {
        $this->save(['residency_status' => 'resident']);
        $this->save(['marital_status' => 'single']);

        $s = $this->gate->status($this->aisyah->id, 2026);

        $this->assertSame('2 of 6 answered, 33%', $s['label']);
        $this->assertSame('Incomplete', $s['status']);
        $this->assertSame('Q6', $s['next_question']);
        $this->assertSame(['Q6', 'Q7', 'Q8', 'Q12'], array_column($s['open'], 'id'));
    }

    // TC-F0-03
    public function test_married_flow_ends_complete_at_nine_of_nine(): void
    {
        $this->save(['residency_status' => 'resident', 'marital_status' => 'married']);
        $s = $this->gate->status($this->aisyah->id, 2026);
        $this->assertSame('Incomplete', $s['status']);
        $this->assertContains('Q3', array_column($s['open'], 'id'));

        $this->save(['spouse_has_income' => false]);
        $s = $this->gate->status($this->aisyah->id, 2026);
        $this->assertSame('3 of 8 answered, 37%', $s['label']);
        $this->assertSame(['Q4', 'Q6', 'Q7', 'Q8', 'Q12'], array_column($s['open'], 'id'));

        $this->save(['spouse_is_disabled' => false]);                 // Q11 appears
        $this->assertSame(9, $this->gate->status($this->aisyah->id, 2026)['visible']);
        $this->save(['spouse_foreign_income_above_limit' => false, 'is_pensionable_public_servant' => false, 'is_disabled' => false]);
        $this->service->confirmDependants($this->aisyah->id, 2026, $this->aisyah->id);   // "I have no dependants"
        $this->save(['has_first_home' => false]);

        $s = $this->gate->status($this->aisyah->id, 2026);
        $this->assertSame('9 of 9 answered, 100%', $s['label']);
        $this->assertSame('Complete', $s['status']);
        $this->assertNull($s['next_question']);
    }

    // TC-F0-04: married to divorced clears the spouse facts in the same version and says which
    public function test_hidden_answers_are_cleared_in_the_same_version(): void
    {
        $this->save(['residency_status' => 'resident', 'marital_status' => 'married', 'spouse_has_income' => false, 'spouse_is_disabled' => true]);
        $before = TaxpayerProfile::where('is_current', true)->first();

        $r = $this->save(['marital_status' => 'divorced']);

        $this->assertTrue($r['saved']);
        $this->assertSame($before->version_no + 1, $r['profile']->version_no);
        $this->assertNull($r['profile']->spouse_has_income);
        $this->assertNull($r['profile']->spouse_is_disabled);
        $this->assertSame(['Q3', 'Q4'], array_column($r['cleared'], 'id'));
        $this->assertContains('Q5', array_column($this->gate->status($this->aisyah->id, 2026)['open'], 'id'));
        $this->assertSame(1, TaxpayerProfile::where('is_current', true)->count());
        $this->assertSame(2, TaxpayerProfile::count()); // the old version is kept
    }

    public function test_changing_spouse_disability_to_yes_clears_q11_and_first_home_no_clears_q9_q10_q13(): void
    {
        $this->save(['marital_status' => 'married', 'spouse_is_disabled' => false, 'spouse_foreign_income_above_limit' => true]);
        $r = $this->save(['spouse_is_disabled' => true]);
        $this->assertSame(['Q11'], array_column($r['cleared'], 'id'));

        $this->save(['has_first_home' => true, 'first_home_spa_date' => '2026-02-01', 'first_home_price' => '450000.00', 'first_home_earns_income' => false]);
        $r = $this->save(['has_first_home' => false]);
        $this->assertSame(['Q9', 'Q10', 'Q13'], array_column($r['cleared'], 'id'));
        $this->assertNull($r['profile']->first_home_price_sen);
    }

    // SRS-F0-08 point 3
    public function test_a_save_that_changes_nothing_writes_nothing(): void
    {
        $this->save(['residency_status' => 'resident']);
        $r = $this->save(['residency_status' => 'resident']);

        $this->assertFalse($r['saved']);
        $this->assertSame(1, TaxpayerProfile::count());
        $this->assertFalse($this->save([])['saved']);
    }

    // TC-F0-22
    public function test_first_home_warnings_and_errors(): void
    {
        $a = $this->save(['has_first_home' => true, 'first_home_spa_date' => '2024-12-31']);
        $this->assertTrue($a['saved']);
        $this->assertContains('First-home loan relief is for an agreement signed from 01/01/2025 to 31/12/2027', $a['warnings']);

        $b = $this->save(['first_home_price' => '800000.00']);
        $this->assertTrue($b['saved']);
        $this->assertSame(80_000_000, $b['profile']->first_home_price_sen);
        $this->assertContains('No relief tier covers a price above RM 750,000', $b['warnings']);

        $c = $this->save(['first_home_price' => '0.00']);
        $this->assertFalse($c['saved']);
        $this->assertArrayHasKey('first_home_price', $c['errors']);
        $this->assertSame(80_000_000, TaxpayerProfile::where('is_current', true)->first()->first_home_price_sen);
    }

    public function test_price_limits_dates_and_hidden_answers_are_errors(): void
    {
        $this->save(['has_first_home' => true]);

        foreach (['100000000.00', '12.345', 'abc', '-5'] as $bad) {
            $this->assertArrayHasKey('first_home_price', $this->save(['first_home_price' => $bad])['errors'], $bad);
        }
        $this->assertSame(9_999_999_999, $this->save(['first_home_price' => '99999999.99'])['profile']->first_home_price_sen);

        $this->assertArrayHasKey('first_home_spa_date', $this->save(['first_home_spa_date' => '2026-02-30'])['errors']);

        $w = $this->save(['first_home_spa_date' => '2027-03-01']);                    // after the end of YA 2026
        $this->assertContains('The agreement is dated after this YA', $w['warnings']);

        // a spouse answer while marital status does not show the question (single)
        $this->save(['marital_status' => 'single']);
        $this->assertArrayHasKey('spouse_has_income', $this->save(['spouse_has_income' => true])['errors']);
        $this->assertArrayHasKey('pays_alimony', $this->save(['pays_alimony' => true])['errors']);
        $this->assertArrayHasKey('marital_status', $this->save(['marital_status' => 'engaged'])['errors']);
    }

    // SRS-F0-02 point 5
    public function test_account_name_and_language(): void
    {
        $this->assertSame([], $this->service->saveAccount($this->aisyah, 'Aisyah Rahman', 'ms'));
        $this->assertSame('ms', $this->aisyah->fresh()->language);

        $this->assertArrayHasKey('name', $this->service->saveAccount($this->aisyah, '', null));
        $this->assertArrayHasKey('name', $this->service->saveAccount($this->aisyah, str_repeat('a', 101), null));
        $this->assertArrayHasKey('language', $this->service->saveAccount($this->aisyah, null, 'fr'));
        $this->assertSame([], $this->service->saveAccount($this->aisyah, str_repeat('a', 100), 'en'));
    }

    // TC-F0-27 (a) to (c)
    public function test_visibility_rules(): void
    {
        $this->save(['marital_status' => 'married', 'spouse_is_disabled' => true]);
        $ids = fn () => array_column($this->gate->status($this->aisyah->id, 2026)['open'], 'id');
        $this->assertNotContains('Q11', $ids());   // (a)
        $this->assertContains('Q12', $ids());

        $this->save(['spouse_is_disabled' => false]);
        $this->assertContains('Q11', $ids());      // (b)

        $this->save(['has_first_home' => true]);
        $this->assertEqualsCanonicalizing(['Q9', 'Q10', 'Q13'], array_values(array_intersect($ids(), ['Q9', 'Q10', 'Q13']))); // (c)
    }

    // TC-F0-27 (d), TC-F0-26 last sentence
    public function test_incomplete_dependant_blocks_confirmation(): void
    {
        $this->save(['residency_status' => 'resident']);
        $this->addChild(2026, ['relief_shared' => null, 'own_income_above_relief' => null]);

        $r = $this->service->confirmDependants($this->aisyah->id, 2026, $this->aisyah->id);

        $this->assertFalse($r['saved']);
        $this->assertArrayHasKey('dependants_confirmed', $r['errors']);
        $this->assertFalse(TaxpayerProfile::where('is_current', true)->first()->dependants_confirmed);
    }

    // TC-F0-26: the gate for a copied YA 2027 profile, then it lifts; YA 2026 is unaffected
    public function test_gate_blocks_until_dependants_are_confirmed_then_lifts(): void
    {
        foreach ([2026, 2027] as $year) {
            $this->save(['residency_status' => 'resident', 'marital_status' => 'single', 'is_disabled' => false,
                'has_first_home' => false, 'is_pensionable_public_servant' => false], $year);
        }
        $this->addChild(2027);
        $this->service->confirmDependants($this->aisyah->id, 2026, $this->aisyah->id);

        // YA 2027: dependants not confirmed, so Incomplete with the open question Dependants
        $s = $this->gate->status($this->aisyah->id, 2027);
        $this->assertFalse($s['complete']);
        $this->assertSame([['id' => 'Q7', 'label' => 'Dependants']], $s['open']);
        try {
            $this->gate->assertComplete($this->aisyah->id, 2027);
            $this->fail('The gate must refuse an Incomplete YA.');
        } catch (ProfileIncomplete $e) {
            $this->assertSame(2027, $e->year);
            $this->assertSame('Complete your profile for YA 2027', $e->getMessage());
        }

        // YA 2026 works normally
        $this->gate->assertComplete($this->aisyah->id, 2026);

        // "These are all my dependants": the gate lifts at once
        $this->assertTrue($this->service->confirmDependants($this->aisyah->id, 2027, $this->aisyah->id)['saved']);
        $this->gate->assertComplete($this->aisyah->id, 2027);
        $this->assertSame('Complete', $this->gate->status($this->aisyah->id, 2027)['status']);
    }

    public function test_year_with_no_profile_row_is_incomplete_with_every_question_open(): void
    {
        $s = $this->gate->status($this->aisyah->id, 2028);

        $this->assertSame(0, $s['answered']);
        $this->assertSame('0 of 6 answered, 0%', $s['label']);
        $this->assertSame('Q1', $s['next_question']);
        $this->assertSame(0, TaxpayerProfile::count()); // reading creates nothing
    }

    public function test_money_parsing(): void
    {
        $this->assertSame(45_000_000, ProfileValidator::rmToSen('450000'));
        $this->assertSame(45_000_050, ProfileValidator::rmToSen('450000.5'));
        $this->assertSame(45_000_005, ProfileValidator::rmToSen('450000.05'));
        $this->assertNull(ProfileValidator::rmToSen('450000.055'));
        $this->assertNull(ProfileValidator::rmToSen(''));
    }
}
