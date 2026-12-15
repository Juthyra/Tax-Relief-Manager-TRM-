<?php

namespace Tests\Unit;

use App\Services\Profile\ProfileIds;
use PHPUnit\Framework\TestCase;

/**
 * Pins the UUID v5 namespace (SRS-F0-17, SD-F0-09; approved by the owner on 08/12/2026).
 *
 * The expected ids were made by Python's uuid.uuid5, a second implementation, so a change of the namespace
 * or of the text that is hashed fails here. If this test fails, do not edit the expected values:
 * every stored profile_id would stop matching the server's check (SD-F0-17).
 */
class ProfileIdsTest extends TestCase
{
    private const USER = '018f0000-0000-7000-8000-00000000a15a';

    public function test_namespace_is_the_one_the_owner_approved(): void
    {
        $this->assertSame('7c1e4b52-3d0a-4a8e-9f6b-2a5d8e1c9b30', ProfileIds::NAMESPACE);
    }

    public function test_profile_ids_are_pinned(): void
    {
        $this->assertSame('2cb992d1-1e21-544e-a414-437c8f93e13f', ProfileIds::profileId(self::USER, 2026));
        $this->assertSame('a9a5e4e3-921a-5d29-baf0-7bf13e97ea22', ProfileIds::profileId(self::USER, 2027));
    }

    public function test_copied_dependant_id_is_pinned(): void
    {
        $profileId = ProfileIds::profileId(self::USER, 2026);

        $this->assertSame(
            '9dc0da57-dc1a-5406-927d-1edf9d06954b',
            ProfileIds::copiedDependantId($profileId, '018f0000-0000-7000-8000-0000000000c1'),
        );
    }
}
