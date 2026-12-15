<?php

namespace App\Services\Account;

/**
 * SRS-F5-02 items 1 and 2: 12 to 128 characters, any characters; refused when equal to the email or to the part
 * before the @ (case-insensitive) or when on the common-password list. Returns the failing rules by code so the
 * screen can name them beside the field. No composition rules, no forced change (SD-F5-02).
 */
class PasswordPolicy
{
    public const MIN = 12;

    public const MAX = 128;

    /** @var array<string, int>|null the list, lower case, as keys */
    private static ?array $common = null;

    /** @return list<string> codes: too_short, too_long, equals_email, equals_email_name, common */
    public function failures(string $password, string $email): array
    {
        $failed = [];
        $length = mb_strlen($password);

        if ($length < self::MIN) {
            $failed[] = 'too_short';
        }
        if ($length > self::MAX) {
            $failed[] = 'too_long';
        }

        $lower = mb_strtolower($password);
        $email = mb_strtolower(trim($email));
        if ($email !== '' && $lower === $email) {
            $failed[] = 'equals_email';
        } elseif (str_contains($email, '@') && $lower === strstr($email, '@', true)) {
            $failed[] = 'equals_email_name';
        }

        if (isset($this->commonList()[$lower])) {
            $failed[] = 'common';
        }

        return $failed;
    }

    /** @return array<string, int> */
    private function commonList(): array
    {
        return self::$common ??= array_flip(array_filter(
            array_map('trim', file(resource_path('data/common-passwords.txt'), FILE_IGNORE_NEW_LINES)),
            fn (string $w) => $w !== '',
        ));
    }
}
