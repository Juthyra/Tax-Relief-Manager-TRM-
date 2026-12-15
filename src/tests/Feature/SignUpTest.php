<?php

namespace Tests\Feature;

use App\Mail\SignUpAttemptNotice;
use App\Models\User;
use App\Services\Account\Invitations;
use App\Services\Account\PasswordPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** F5 basic account: sign-up by invitation, password rules, consent record. SRS-F5-01, 02, 04; TC-F5-01 to 03. Test data only. */
class SignUpTest extends TestCase
{
    use RefreshDatabase;

    private string $adminId;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $admin = new User(['email' => 'admin@example.com', 'language' => 'en']);
        $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();
        $this->adminId = $admin->id;
    }

    private function code(): string
    {
        return app(Invitations::class)->issue($this->adminId);
    }

    /** @param array<string, mixed> $over */
    private function signUp(string $code, array $over = [])
    {
        return $this->postJson('/sign-up', $over + [
            'invitation_code' => $code,
            'email' => 'Aisyah@Example.com',
            'password' => 'correct horse battery 7',
            'language' => 'ms',
            'consent' => true,
        ]);
    }

    public function test_tc_f5_01_valid_invitation_creates_the_account(): void
    {
        $code = $this->code();

        $this->signUp($code)->assertOk()->assertJson(['status' => 'check_your_email']);

        $user = User::where('email', 'aisyah@example.com')->firstOrFail();
        $this->assertSame('active', $user->status);
        $this->assertSame('user', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('ms', $user->language);

        $consent = DB::table('consent_records')->where('user_id', $user->id)->first();
        $this->assertSame('CORE', $consent->purpose);
        $this->assertSame(1, $consent->text_version);
        $this->assertSame('ms', $consent->language);
        $this->assertNotNull($consent->accepted_at);

        $inv = DB::table('invitations')->where('used_by', $user->id)->first();
        $this->assertNotNull($inv->used_at);

        $cred = DB::table('credentials')->where('user_id', $user->id)->first();
        $this->assertStringStartsWith('$argon2id$', $cred->password_hash);
        $this->assertTrue(Hash::driver('argon2id')->check('correct horse battery 7', $cred->password_hash));
        $this->assertDatabaseMissing('invitations', ['code_hash' => $code]); // only the hash is stored
        $this->assertDatabaseMissing('taxpayer_profiles', ['user_id' => $user->id]); // no profile row yet
    }

    public function test_tc_f5_02_a_to_c_bad_invitations_create_nothing(): void
    {
        $users = User::count();
        $used = $this->code();
        $this->signUp($used)->assertOk();
        $old = $this->code();
        DB::table('invitations')->update(['expires_at' => now()->subDay()]); // all expired, then a fresh used one below
        $this->travelTo(now()->addDays(8));

        foreach (['', 'no-such-code', $used, $old] as $code) {
            $this->signUp($code, ['email' => 'other@example.com'])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['invitation_code'])
                ->assertJsonPath('errors.invitation_code.0', 'This invitation cannot be used. Ask for a new one.');
        }
        $this->assertSame($users + 1, User::count());
    }

    public function test_an_invitation_is_valid_for_7_days(): void
    {
        $code = $this->code();
        $this->travelTo(now()->addDays(6)->addHours(23));
        $this->assertTrue(app(Invitations::class)->isUsable($code));
        $this->travelTo(now()->addHours(2));
        $this->assertFalse(app(Invitations::class)->isUsable($code));
    }

    public function test_tc_f5_02_d_a_registered_email_gets_the_same_answer_and_a_notice(): void
    {
        $this->signUp($this->code())->assertOk();
        $second = $this->code();

        $this->signUp($second, ['email' => 'aisyah@example.com'])->assertOk()->assertJson(['status' => 'check_your_email']);

        $this->assertSame(1, User::where('email', 'aisyah@example.com')->count());
        Mail::assertSent(SignUpAttemptNotice::class, fn ($m) => $m->hasTo('aisyah@example.com'));
        $this->assertTrue(app(Invitations::class)->isUsable($second)); // not used up
    }

    public function test_tc_f5_02_e_consent_must_be_ticked(): void
    {
        $code = $this->code();
        $this->signUp($code, ['consent' => false])->assertStatus(422)->assertJsonValidationErrors(['consent']);
        $this->assertNull(User::where('email', 'aisyah@example.com')->first());
        $this->assertTrue(app(Invitations::class)->isUsable($code));
    }

    public function test_language_and_email_are_validated(): void
    {
        $code = $this->code();
        $this->signUp($code, ['language' => 'fr'])->assertJsonValidationErrors(['language']);
        $this->signUp($code, ['email' => 'not-an-email'])->assertJsonValidationErrors(['email']);
        $this->signUp($code, ['email' => str_repeat('a', 250).'@x.my'])->assertJsonValidationErrors(['email']);
    }

    public function test_a_sign_up_cannot_set_role_or_status(): void
    {
        $this->signUp($this->code(), ['role' => 'admin', 'status' => 'disabled'])->assertOk();
        $user = User::where('email', 'aisyah@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertSame('active', $user->status);
    }

    public function test_at_most_10_attempts_per_hour_per_device(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->signUp('wrong-'.$i)->assertStatus(422);
        }
        $this->signUp('wrong-11')->assertStatus(429);
    }

    /** @return array<string, array{string, string, list<string>}> */
    public static function passwords(): array
    {
        return [
            'short' => ['short1', 'aisyah@example.com', ['too_short']],
            'equals email' => ['aisyah@example.com', 'aisyah@example.com', ['equals_email']],
            'equals the part before @' => ['AISYAH', 'aisyah@example.com', ['too_short', 'equals_email_name']],
            'common' => ['password1234', 'aisyah@example.com', ['common']],
            'common in upper case' => ['PASSWORD1234', 'aisyah@example.com', ['common']],
            '128 characters' => [str_repeat('x7', 64), 'aisyah@example.com', []],
            '129 characters' => [str_repeat('x7', 64).'q', 'aisyah@example.com', ['too_long']],
            'spaces allowed' => ['my cat sleeps all day', 'aisyah@example.com', []],
            'no mix required' => ['onlylowercaseletters', 'aisyah@example.com', []],
        ];
    }

    /**
     * @dataProvider passwords
     *
     * @param  list<string>  $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('passwords')]
    public function test_tc_f5_03_password_rules(string $password, string $email, array $expected): void
    {
        $this->assertSame($expected, (new PasswordPolicy)->failures($password, $email));
    }

    public function test_a_long_name_part_equal_password_is_refused(): void
    {
        $this->assertSame(['equals_email_name'], (new PasswordPolicy)->failures('aisyah.rahman88', 'aisyah.rahman88@example.com'));
    }
}
