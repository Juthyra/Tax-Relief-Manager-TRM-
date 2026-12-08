<?php

namespace App\Models;

use App\Models\Concerns\IsVersionedRow;
use Illuminate\Database\Eloquent\Model;

/** R1: the table and test data only; no screen until R2 (SD-F0-07, SD-F0-20, DA-30). */
class HouseholdLink extends Model
{
    use IsVersionedRow;

    protected $primaryKey = 'row_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'joint_assessment' => 'boolean',
            'is_current' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }
}
