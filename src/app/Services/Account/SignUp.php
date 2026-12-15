<?php

namespace App\Services\Account;

use App\Mail\SignUpAttemptNotice;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SRS-F5-01 sign-up by invitation and the CORE consent record of SRS-F5-04.
 * The email verification message is the launch account (SRS-F5-03) and is not sent here.
 */
class SignUp
{
    /** Version of the consent text. R1 uses the draft with the headings of B3.5 (SD-F5-12). */
    public const CONSENT_VERSION = 1;

    public const INVITATION_MESSAGE = 'This invitation cannot be used. Ask for a new one.';

    private const PASSWORD_MESSAGES = [
        'too_short' => 'Use at least 12 characters.',
        'too_long' => 'Use at most 128 characters.',
        'equals_email' => 'The password must not be your email.',
        'equals_email_name' => 'The password must not be the first part of your email.',
        'common' => 'This password is too common. Choose another.',
    ];

    public function __construct(private Invitations $invitations, private PasswordPolicy $policy) {}

    /**
     * @param  array<string, mixed>  $input  invitation_code, email, password, language (en or ms), consent (bool)
     * @return bool true: the screen says "Check your email" (also when the email was already registered, item 5)
     *
     * @throws ValidationException
     */
    public function register(array $input): bool
    {
        $code = is_string($input['invitation_code'] ?? null) ? $input['invitation_code'] : '';
        $email = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $language = $input['language'] ?? null;

        // An unusable invitation shows one message and creates nothing (items 2 and 5).
        if ($code === '' || ! $this->invitations->isUsable($code)) {
            throw ValidationException::withMessages(['invitation_code' => self::INVITATION_MESSAGE]);
        }

        $errors = [];
        if (mb_strlen($email) < 5 || mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        }
        foreach ($this->policy->failures($password, $email) as $rule) {
            $errors['password'][] = self::PASSWORD_MESSAGES[$rule];
        }
        if (! in_array($language, ['en', 'ms'], true)) {
            $errors['language'] = 'Choose English or Bahasa Malaysia.';
        }
        if (($input['consent'] ?? false) !== true) {
            $errors['consent'] = 'You must accept the consent to create an account.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Hash before looking the email up, so a registered and a new address take about the same time (item 5).
        $hash = Hash::driver('argon2id')->make($password);

        if (User::where('email', $email)->exists()) {
            Mail::to($email)->send(new SignUpAttemptNotice);

            return true; // the invitation is not used and nothing is created
        }

        try {
            DB::transaction(function () use ($code, $email, $hash, $language): void {
                $user = new User(['email' => $email, 'language' => $language]);
                $user->forceFill(['role' => 'user', 'status' => 'active'])->save();

                if (! $this->invitations->consume($code, $user->id)) {
                    throw ValidationException::withMessages(['invitation_code' => self::INVITATION_MESSAGE]);
                }

                DB::table('credentials')->insert([
                    'user_id' => $user->id,
                    'password_hash' => $hash,
                    'hash_algorithm' => 'argon2id',
                    'password_changed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('consent_records')->insert([
                    'id' => (string) Str::uuid7(),
                    'user_id' => $user->id,
                    'purpose' => 'CORE',
                    'text_version' => self::CONSENT_VERSION,
                    'language' => $language,
                    'accepted_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Two requests with the same new email: the loser sees the same screen as a registered email.
            Mail::to($email)->send(new SignUpAttemptNotice);
        }

        return true;
    }
}
