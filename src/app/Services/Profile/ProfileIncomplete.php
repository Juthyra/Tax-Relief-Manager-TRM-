<?php

namespace App\Services\Profile;

use RuntimeException;

/** Thrown when a feature asks for a YA whose profile is Incomplete (the gate, SRS-F0-03 point 5). */
final class ProfileIncomplete extends RuntimeException
{
    /** @param list<array{id: string, label: string}> $open */
    public function __construct(public readonly int $year, public readonly array $open)
    {
        parent::__construct("Complete your profile for YA {$year}");
    }
}
