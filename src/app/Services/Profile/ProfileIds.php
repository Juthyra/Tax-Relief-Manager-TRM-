<?php

namespace App\Services\Profile;

use Ramsey\Uuid\Rfc4122\FieldsInterface;
use Ramsey\Uuid\Uuid;

/**
 * Id rules of F0 (SRS-F0-17 point 3, SD-F0-09, SD-F0-15, SD-F0-17, ERD-F0 rule 4).
 *
 * row_id: UUID v7 made on the device. profile_id: UUID v5 of "profile:{user_id}:{year}".
 * dependant_id: UUID v5 of "{profile_id}:{person_key}" for a copy, UUID v7 for a dependant the user adds.
 */
final class ProfileIds
{
    /**
     * The fixed namespace of the UUID v5 ids. Approved by the owner on 08/12/2026 (SRS-F0-17, SD-F0-09).
     * NEVER CHANGE IT: every profile_id and copied dependant_id on every device and on the server is derived from it.
     * ProfileIdsTest pins the exact ids that it gives.
     */
    public const NAMESPACE = '7c1e4b52-3d0a-4a8e-9f6b-2a5d8e1c9b30';

    public static function isUuidV7(mixed $value): bool
    {
        return self::versionOf($value) === 7;
    }

    public static function isUuidV5(mixed $value): bool
    {
        return self::versionOf($value) === 5;
    }

    public static function profileId(string $userId, int $year): string
    {
        return Uuid::uuid5(self::NAMESPACE, "profile:{$userId}:{$year}")->toString();
    }

    public static function copiedDependantId(string $profileId, string $personKey): string
    {
        return Uuid::uuid5(self::NAMESPACE, "{$profileId}:{$personKey}")->toString();
    }

    /** A dependant_id is a v5 (copy) or a v7 (added by the user). */
    public static function isValidDependantId(mixed $value): bool
    {
        return self::isUuidV5($value) || self::isUuidV7($value);
    }

    private static function versionOf(mixed $value): ?int
    {
        if (! is_string($value) || ! Uuid::isValid($value)) {
            return null;
        }

        $fields = Uuid::fromString($value)->getFields();

        // Only RFC 4122 variant ids carry a version.
        if (! $fields instanceof FieldsInterface || $fields->getVariant() !== 2) {
            return null;
        }

        return $fields->getVersion();
    }
}
