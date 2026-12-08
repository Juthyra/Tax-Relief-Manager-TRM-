<?php

namespace App\Models;

use App\Models\Concerns\IsVersionedRow;
use Illuminate\Database\Eloquent\Model;

/** One version row of a dependant (DA-17, DA-28). SRS-F0-07, SRS-F0-08. */
class Dependant extends Model
{
    use IsVersionedRow;

    protected $primaryKey = 'row_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'date_of_birth' => 'date',
            'is_disabled' => 'boolean',
            'is_unmarried' => 'boolean',
            'relief_shared' => 'boolean',
            'own_income_above_relief' => 'boolean',
            'is_current' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }
}
