<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SRS-F0-07, SRS-F0-08, DA-17, DA-26, DA-28, SD-F0-10, SD-F0-15. ERD-F0 section 4 rules 2, 3, 12.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dependants', function (Blueprint $table) {
            $table->uuid('row_id')->primary();             // UUID v7 made on the device
            $table->uuid('dependant_id');                  // v5 for a copy, v7 when added; same on every version
            $table->unsignedInteger('version_no');
            // Link by value to taxpayer_profiles.profile_id. No foreign key: profile_id is not unique (SD-F0-15).
            $table->uuid('profile_id');
            $table->uuid('person_key');                    // same person across years
            $table->string('display_name', 50);            // nickname, 1 to 50; no identity number (SD-F0-06)
            $table->string('type');                        // child or parent
            $table->date('date_of_birth');
            $table->boolean('is_disabled')->nullable();
            $table->boolean('is_unmarried')->nullable();   // child only
            $table->string('education_level')->nullable();
            $table->boolean('relief_shared')->nullable();
            $table->boolean('own_income_above_relief')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestampTz('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestampTz('updated_at');             // also the client edit time (SD-F0-17)
            $table->foreignUuid('updated_by')->constrained('users');

            $table->unique(['dependant_id', 'version_no']);
            $table->index('profile_id');
        });

        // Rule 2: one current row per profile and person.
        DB::statement('CREATE UNIQUE INDEX dependants_one_current ON dependants (profile_id, person_key) WHERE is_current');

        DB::statement("ALTER TABLE dependants ADD CONSTRAINT dependants_type_check CHECK (type IN ('child', 'parent'))");
        DB::statement("ALTER TABLE dependants ADD CONSTRAINT dependants_education_check CHECK (education_level IN ('none', 'school', 'pre_university', 'diploma_or_above_my', 'degree_or_above_overseas', 'other'))");
        DB::statement('ALTER TABLE dependants ADD CONSTRAINT dependants_name_check CHECK (char_length(display_name) BETWEEN 1 AND 50)');
        DB::statement('ALTER TABLE dependants ADD CONSTRAINT dependants_version_check CHECK (version_no >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('dependants');
    }
};
