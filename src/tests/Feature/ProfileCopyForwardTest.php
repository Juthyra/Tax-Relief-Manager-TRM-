<?php

namespace Tests\Feature;

use App\Contracts\RuleSetYears;
use App\Events\ProfileChanged;
use App\Models\Dependant;
use App\Models\TaxpayerProfile;
use App\Models\User;
use App\Services\Profile\DependantService;
use App\Services\Profile\ProfileCopier;
use App\Services\Profile\ProfileFacts;
use App\Services\Profile\ProfileGate;
use App\Services\Profile\ProfileIds;
use App\Services\Profile\ProfileService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Blocks 7 and 13 of F0: the profile of a new YA and serving profile facts (SRS-F0-04, SRS-F0-15).
 * Aisyah is the test family of B3.2 and B3.4.
 */
class ProfileCopyForwardTest extends TestCase
{
    use RefreshDatabase;

    private User $aisyah;

    private ProfileService $profiles;

    private DependantService $dependants;

    private ProfileCopier $copier;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aisyah = User::factory()->create(['name' => 'Aisyah']);
        $this->profiles = new ProfileService;
        $this->dependants = new DependantService;
        $this->copier = $this->app->make(ProfileCopier::class);
        $this->today = CarbonImmutable::parse('2026-11-13 10:00:00');
    }

    /** Aisyah's active, Complete YA 2026 profile with her three children (B3.2). */
    private function aisyah2026(): void
    {
        $id = $this->aisyah->id;
        $this->profiles->saveAnswers($id, 2026, [
            'residency_status' => 'resident', 'marital_status' => 'married', 'spouse_has_income' => false,
            'spouse_is_disabled' => false, 'spouse_foreign_income_above_limit' => false, 'is_disabled' => false,
            'has_first_home' => false, 'is_pensionable_public_servant' => false,
        ], $id, $this->today);

        foreach ([['Aina', '2010-03-15'], ['Hakim', '2008-12-31'], ['Zara', '2009-01-01']] as [$name, $dob]) {
            $r = $this->dependants->add($id, 2026, [
                'display_name' => $name, 'type' => 'child', 'date_of_birth' => $dob, 'is_disabled' => false, 'is_unmarried' => true,
                'education_level' => 'school', 'relief_shared' => false, 'own_income_above_relief' => false,
            ], $id, $this->today);
            $this->assertTrue($r['saved']);
        }
        $this->assertTrue($this->profiles->confirmDependants($id, 2026, $id, $this->today)['saved']);
    }

    // TC-F0-07 (the F0 part; the gate screen and the R20 cap belong to F2)
    public function test_first_open_of_ya_2027_makes_a_draft_copy_by_the_system(): void
    {
        $this->aisyah2026();
        $source = TaxpayerProfile::where('year', 2026)->where('is_current', true)->first();
        Event::fake([ProfileChanged::class]);

        $r = $this->copier->ensure($this->aisyah->id, 2027, $this->today);

        $this->assertTrue($r['created']);
        $this->assertSame(2026, $r['copied_from']);
        $p = $r['profile'];
        $this->assertSame(2027, $p->year);
        $this->assertSame(2026, $p->copied_from_year);
        $this->assertSame('draft', $p->state);
        $this->assertFalse($p->dependants_confirmed);
        $this->assertSame(1, $p->version_no);
        $this->assertSame(ProfileIds::profileId($this->aisyah->id, 2027), $p->profile_id);
        $this->assertSame(User::SYSTEM_ID, $p->created_by);
        $this->assertSame(User::SYSTEM_ID, $p->updated_by);
        $this->assertSame('Profile for YA 2027 was copied from YA 2026 on 13/11/2026. Check it.', $r['notice']);

        // every fact is copied
        foreach (['residency_status', 'marital_status', 'spouse_has_income', 'spouse_is_disabled', 'is_disabled', 'has_first_home', 'is_pensionable_public_servant'] as $fact) {
            $this->assertSame($source->$fact, $p->$fact, $fact);
        }

        // three dependants: new row_id, new dependant_id (UUID v5 of "{profile_id}:{person_key}"), same person_key
        $old = Dependant::where('profile_id', $source->profile_id)->get()->keyBy('person_key');
        $new = Dependant::where('profile_id', $p->profile_id)->get();
        $this->assertCount(3, $new);
        foreach ($new as $d) {
            $this->assertTrue($old->has($d->person_key));
            $this->assertNotSame($old[$d->person_key]->row_id, $d->row_id);
            $this->assertNotSame($old[$d->person_key]->dependant_id, $d->dependant_id);
            $this->assertSame(ProfileIds::copiedDependantId($p->profile_id, $d->person_key), $d->dependant_id);
            $this->assertTrue(ProfileIds::isUuidV5($d->dependant_id));
            $this->assertSame(1, $d->version_no);
            $this->assertSame(User::SYSTEM_ID, $d->created_by);
            $this->assertSame($old[$d->person_key]->display_name, $d->display_name);
        }

        // the gate shows for YA 2027 until the list is confirmed; YA 2026 is untouched
        $gate = new ProfileGate;
        $this->assertSame([['id' => 'Q7', 'label' => 'Dependants']], $gate->status($this->aisyah->id, 2027)['open']);
        $this->assertTrue($gate->status($this->aisyah->id, 2026)['complete']);
        $this->assertTrue($this->profiles->confirmDependants($this->aisyah->id, 2027, $this->aisyah->id, $this->today)['saved']);
        $this->assertTrue($gate->status($this->aisyah->id, 2027)['complete']);

        // EV-03 for the copy
        Event::assertDispatched(ProfileChanged::class, fn ($e) => $e->ya === 2027 && $e->profileId === $p->profile_id && $e->versionNo === 1);
    }

    // TC-F0-08
    public function test_second_open_creates_nothing_and_a_change_in_ya_2026_does_not_touch_ya_2027(): void
    {
        $this->aisyah2026();
        $this->copier->ensure($this->aisyah->id, 2027, $this->today);
        $rows = TaxpayerProfile::count();
        $dependants = Dependant::count();

        $again = $this->copier->ensure($this->aisyah->id, 2027, $this->today->addDay());
        $this->assertFalse($again['created']);
        $this->assertSame($rows, TaxpayerProfile::count());
        $this->assertSame($dependants, Dependant::count());

        $this->profiles->saveAnswers($this->aisyah->id, 2026, ['is_disabled' => true], $this->aisyah->id, $this->today->addDays(2));
        $this->assertFalse(TaxpayerProfile::where('year', 2027)->where('is_current', true)->first()->is_disabled);
        $this->assertSame(1, TaxpayerProfile::where('year', 2027)->count());
    }

    // SRS-F0-04 point 2
    public function test_source_is_the_nearest_earlier_year_else_the_nearest_later(): void
    {
        $id = $this->aisyah->id;
        $this->profiles->saveAnswers($id, 2025, ['residency_status' => 'resident', 'marital_status' => 'single'], $id, $this->today);
        $this->profiles->saveAnswers($id, 2026, ['residency_status' => 'resident', 'marital_status' => 'married'], $id, $this->today);

        $this->assertSame(2026, $this->copier->ensure($id, 2027, $this->today)['copied_from']);
        $this->assertSame('married', TaxpayerProfile::where('year', 2027)->first()->marital_status);
    }

    public function test_with_only_a_later_year_it_copies_from_that_one(): void
    {
        $id = $this->aisyah->id;
        $this->profiles->saveAnswers($id, 2027, ['residency_status' => 'resident', 'marital_status' => 'divorced'], $id, $this->today);

        $r = $this->copier->ensure($id, 2025, $this->today);

        $this->assertSame(2027, $r['copied_from']);
        $this->assertSame('divorced', $r['profile']->marital_status);
    }

    public function test_a_user_with_no_profile_gets_no_copy(): void
    {
        $r = $this->copier->ensure($this->aisyah->id, 2026, $this->today);

        $this->assertFalse($r['created']);
        $this->assertNull($r['profile']);
        $this->assertSame(0, TaxpayerProfile::count());
    }

    // SRS-F0-04 point 3: removed dependants are not copied; first-home facts are
    public function test_removed_dependants_are_not_copied_and_other_facts_are(): void
    {
        $this->aisyah2026();
        $id = $this->aisyah->id;
        $this->profiles->saveAnswers($id, 2026, ['has_first_home' => true, 'first_home_spa_date' => '2026-02-01', 'first_home_price' => '450000', 'first_home_earns_income' => false], $id, $this->today->addDay());
        $hakim = Dependant::where('display_name', 'Hakim')->first();
        $this->dependants->remove($id, 2026, $hakim->dependant_id, $id, $this->today->addDays(2));

        $p = $this->copier->ensure($id, 2027, $this->today->addDays(3))['profile'];

        $this->assertSame(45_000_000, $p->first_home_price_sen);
        $this->assertSame('2026-02-01', $p->first_home_spa_date->format('Y-m-d'));
        $this->assertSame(['Aina', 'Zara'], Dependant::where('profile_id', $p->profile_id)->orderBy('display_name')->pluck('display_name')->all());
    }

    // SRS-F0-04 point 1, SD-F0-19, TC-F0-32
    public function test_a_year_without_a_rule_set_gets_no_row_and_an_empty_profile(): void
    {
        $this->aisyah2026();
        $rows = TaxpayerProfile::count();
        $facts = $this->app->make(ProfileFacts::class);

        $r = $this->copier->ensure($this->aisyah->id, 2028, $this->today);
        $this->assertFalse($r['created']);
        $this->assertNull($r['profile']);

        $empty = $facts->forYa($this->aisyah->id, 2028, $this->today);
        $this->assertSame(0, $empty['completeness']);
        $this->assertFalse($empty['complete']);
        $this->assertSame([], array_filter($empty['facts'], fn ($v) => $v !== null));
        $this->assertSame([], $empty['dependants']);
        $this->assertSame($rows, TaxpayerProfile::count());   // no row was created

        $this->assertSame([2027, 2026, 2025], $facts->selectableYears());
        $this->assertSame([2025, 2026, 2027], $this->app->make(RuleSetYears::class)->years());
    }

    // SRS-F0-15 points 1 and 2
    public function test_serving_the_profile_makes_the_copy_first_and_returns_ages_at_the_end_of_the_ya(): void
    {
        $this->aisyah2026();
        $facts = $this->app->make(ProfileFacts::class);

        $r = $facts->forYa($this->aisyah->id, 2027, $this->today);

        $this->assertSame(2027, $r['ya']);
        $this->assertSame('draft', $r['state']);
        $this->assertFalse($r['complete']);                   // dependants not confirmed yet
        $this->assertSame(88, $r['completeness']);            // 8 of 9 answered
        $this->assertFalse($r['locked']);
        $this->assertTrue(ProfileIds::isUuidV7($r['row_id']));
        $this->assertSame('married', $r['facts']['marital_status']);
        $this->assertCount(3, $r['dependants']);
        $ages = array_column($r['dependants'], 'age_at_period_end', 'display_name');
        $this->assertSame(['Hakim' => 19, 'Zara' => 18, 'Aina' => 17], $ages);   // B3.2, YA 2027
        $this->assertSame(['dependant_id', 'row_id', 'person_key', 'display_name', 'type', 'date_of_birth', 'is_disabled', 'is_unmarried',
            'education_level', 'relief_shared', 'own_income_above_relief', 'age_at_period_end'], array_keys($r['dependants'][0]));

        $this->assertSame(1, TaxpayerProfile::where('year', 2027)->count());   // serving twice does not copy twice
        $facts->forYa($this->aisyah->id, 2027, $this->today);
        $this->assertSame(1, TaxpayerProfile::where('year', 2027)->count());

        // a removed dependant is not served (SRS-F0-15 point 3)
        $aina = Dependant::where('display_name', 'Aina')->where('profile_id', $r['profile_id'])->first();
        $this->dependants->remove($this->aisyah->id, 2027, $aina->dependant_id, $this->aisyah->id, $this->today->addDay());
        $this->assertCount(2, $facts->forYa($this->aisyah->id, 2027, $this->today)['dependants']);
    }

    // SRS-F0-04 point 4: "Confirm profile"
    public function test_confirm_profile_makes_the_draft_active_without_changing_facts(): void
    {
        $this->aisyah2026();
        $this->copier->ensure($this->aisyah->id, 2027, $this->today);
        Event::fake([ProfileChanged::class]);

        $r = $this->profiles->confirmProfile($this->aisyah->id, 2027, $this->aisyah->id, $this->today->addDay());

        $this->assertTrue($r['saved']);
        $this->assertSame('active', $r['profile']->state);
        $this->assertSame(2, $r['profile']->version_no);
        $this->assertSame('married', $r['profile']->marital_status);
        $this->assertSame(2026, $r['profile']->copied_from_year);
        $this->assertNull(ProfileCopier::notice($r['profile']));        // the notice goes away
        $this->assertSame(1, TaxpayerProfile::where('year', 2027)->where('is_current', true)->count());
        Event::assertDispatched(ProfileChanged::class, fn ($e) => $e->ya === 2027 && $e->versionNo === 2);

        $this->assertFalse($this->profiles->confirmProfile($this->aisyah->id, 2027, $this->aisyah->id)['saved']); // already active
    }

    // SRS-F0-15 point 4: EV-03 after every profile and dependant save
    public function test_ev03_is_raised_after_profile_and_dependant_saves(): void
    {
        Event::fake([ProfileChanged::class]);
        $id = $this->aisyah->id;

        $this->profiles->saveAnswers($id, 2026, ['residency_status' => 'resident'], $id, $this->today);
        Event::assertDispatchedTimes(ProfileChanged::class, 1);

        $this->profiles->saveAnswers($id, 2026, ['residency_status' => 'resident'], $id, $this->today);   // no change, no event
        Event::assertDispatchedTimes(ProfileChanged::class, 1);

        $added = $this->dependants->add($id, 2026, [
            'display_name' => 'Ayah', 'type' => 'parent', 'date_of_birth' => '1960-05-05', 'is_disabled' => false,
        ], $id, $this->today);
        Event::assertDispatchedTimes(ProfileChanged::class, 2);
        Event::assertDispatched(ProfileChanged::class, fn ($e) => $e->ya === 2026 && $e->versionNo === 1 && $e->profileId === ProfileIds::profileId($id, 2026));

        $this->dependants->update($id, 2026, $added['dependant']->dependant_id, ['is_disabled' => true], $id, $this->today->addDay());
        $this->dependants->remove($id, 2026, $added['dependant']->dependant_id, $id, $this->today->addDays(2));
        Event::assertDispatchedTimes(ProfileChanged::class, 4);
    }
}
