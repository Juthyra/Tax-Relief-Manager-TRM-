<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Shared by the versioned tables of F0: the primary key is row_id, a UUID v7 (ADR-004 item 3, DA-02).
 * The device makes the id; when a row is created on the server without one, Laravel makes a UUID v7.
 */
trait IsVersionedRow
{
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['row_id'];
    }
}
