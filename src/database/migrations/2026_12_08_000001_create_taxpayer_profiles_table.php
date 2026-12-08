<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SRS-F0-08, SRS-F0-17, DA-16, DA-19, DA-20, DA-26, DA-28. ERD-F0 section 2 and section 4 rules 1, 3, 4, 12, 14.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxpayer_profiles', function (Blueprint $table) {
            $table->uuid('row_id')->primary();             // UUID v7 made on the device
            $table->uuid('profile_id');                    // UUID v5 of user and year, same on every version
            $table->unsignedInteger('version_no');
            $table->foreignUuid('user_id')->constrained('users');
            $table->unsignedSmallInteger('year');          // no foreign key to TaxYear (SD-F0-19)
            $table->unsignedSmallInteger('copied_from_year')->nullable();
            $table->string('state')->default('draft');
            // Every fact is null only while its question is open (DA-20, SD-F0-14).
            $table->string('residency_status')->nullable();
            $table->string('marital_status')->nullable();
            $table->boolean('spouse_has_income')->nullable();
            $table->boolean('spouse_is_disabled')->nullable();
            $table->boolean('pays_alimony')->nullable();
            $table->boolean('is_disabled')->nullable();
            $table->boolean('joint_assessment')->default(false);   // R2 hook, no control in R1 (SD-F0-07)
            $table->boolean('has_first_home')->nullable();
            $table->date('first_home_spa_date')->nullable();
            $table->bigInteger('first_home_price_sen')->nullable();
            $table->boolean('dependants_confirmed')->default(false);
            $table->boolean('spouse_foreign_income_above_limit')->nullable();
            $table->boolean('is_pensionable_public_servant')->nullable();
            $table->boolean('first_home_earns_income')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestampTz('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestampTz('updated_at');             // also the client edit time (SD-F0-17)
            $table->foreignUuid('updated_by')->constrained('users');

            $table->unique(['profile_id', 'version_no']);
            $table->index(['user_id', 'year']);
        });

        // Rule 1: one current profile per user and year.
        DB::statement('CREATE UNIQUE INDEX taxpayer_profiles_one_current ON taxpayer_profiles (user_id, year) WHERE is_current');

        // Rule 12: check constraints for the text columns with a fixed list.
        DB::statement("ALTER TABLE taxpayer_profiles ADD CONSTRAINT taxpayer_profiles_state_check CHECK (state IN ('draft', 'active'))");
        DB::statement("ALTER TABLE taxpayer_profiles ADD CONSTRAINT taxpayer_profiles_residency_check CHECK (residency_status IN ('resident', 'non_resident'))");
        DB::statement("ALTER TABLE taxpayer_profiles ADD CONSTRAINT taxpayer_profiles_marital_check CHECK (marital_status IN ('single', 'married', 'divorced', 'widowed'))");
        DB::statement('ALTER TABLE taxpayer_profiles ADD CONSTRAINT taxpayer_profiles_version_check CHECK (version_no >= 1)');
        DB::statement('ALTER TABLE taxpayer_profiles ADD CONSTRAINT taxpayer_profiles_price_check CHECK (first_home_price_sen IS NULL OR first_home_price_sen > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('taxpayer_profiles');
    }
};
