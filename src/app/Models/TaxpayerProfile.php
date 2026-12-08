<?php

namespace App\Models;

use App\Models\Concerns\IsVersionedRow;
use Illuminate\Database\Eloquent\Model;

/** One version row of a profile (DA-16, DA-28). SRS-F0-08. */
class TaxpayerProfile extends Model
{
    use IsVersionedRow;

    protected $primaryKey = 'row_id';

    // Rows reach the model only through App\Services\Profile\ProfileStore, which whitelists the columns.
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'version_no' => 'integer',
            'copied_from_year' => 'integer',
            'first_home_price_sen' => 'integer',
            'first_home_spa_date' => 'date',
            'spouse_has_income' => 'boolean',
            'spouse_is_disabled' => 'boolean',
            'pays_alimony' => 'boolean',
            'is_disabled' => 'boolean',
            'joint_assessment' => 'boolean',
            'has_first_home' => 'boolean',
            'dependants_confirmed' => 'boolean',
            'spouse_foreign_income_above_limit' => 'boolean',
            'is_pensionable_public_servant' => 'boolean',
            'first_home_earns_income' => 'boolean',
            'is_current' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }
}
