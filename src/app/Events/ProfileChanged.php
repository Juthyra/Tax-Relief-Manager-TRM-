<?php

namespace App\Events;

/** EV-03 ProfileChanged (ya, profile id, version): raised after every profile or dependant save and every copy (SRS-F0-15 point 4). */
final class ProfileChanged
{
    public function __construct(
        public readonly int $ya,
        public readonly string $profileId,
        public readonly ?int $versionNo,
    ) {}
}
