<?php

namespace App\Services\Account;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** SRS-F5-01 item 2 and SRS-F5-17: single-use invitation codes, valid 7 days, only the hash is stored. */
class Invitations
{
    public const VALID_DAYS = 7;

    /** Makes an invitation for an admin and returns the plain code. It is shown once and never stored. */
    public function issue(string $adminId): string
    {
        $code = Str::random(24);
        DB::table('invitations')->insert([
            'id' => (string) Str::uuid7(),
            'code_hash' => self::hash($code),
            'created_by' => $adminId,
            'created_at' => now(),
            'expires_at' => now()->addDays(self::VALID_DAYS),
        ]);

        return $code;
    }

    public function isUsable(string $code): bool
    {
        return DB::table('invitations')
            ->where('code_hash', self::hash($code))
            ->whereNull('used_at')
            ->where('expires_at', '>', Carbon::now())
            ->exists();
    }

    /** Marks it used. False when it is unknown, used or expired; one statement, so two requests cannot both win. */
    public function consume(string $code, string $userId): bool
    {
        return DB::table('invitations')
            ->where('code_hash', self::hash($code))
            ->whereNull('used_at')
            ->where('expires_at', '>', Carbon::now())
            ->update(['used_by' => $userId, 'used_at' => now()]) === 1;
    }

    private static function hash(string $code): string
    {
        return hash('sha256', trim($code));
    }
}
