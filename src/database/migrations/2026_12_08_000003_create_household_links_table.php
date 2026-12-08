<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SD-F0-07, SD-F0-20, DA-30. ERD-F0 rule 11. Structure and test data only in R1; no screen until R2.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_links', function (Blueprint $table) {
            $table->uuid('row_id')->primary();
            $table->foreignUuid('user_id')->constrained('users');
            $table->foreignUuid('linked_user_id')->constrained('users');
            $table->string('relationship')->nullable();
            $table->boolean('joint_assessment')->default(false);
            $table->string('link_status')->nullable();
            $table->unsignedInteger('version_no')->default(1);
            $table->boolean('is_current')->default(true);
            $table->timestampTz('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();
            $table->timestampTz('created_at');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestampTz('updated_at');
            $table->foreignUuid('updated_by')->constrained('users');

            $table->unique(['user_id', 'linked_user_id', 'version_no']);
        });

        DB::statement('CREATE UNIQUE INDEX household_links_one_current ON household_links (user_id, linked_user_id) WHERE is_current');
    }

    public function down(): void
    {
        Schema::dropIfExists('household_links');
    }
};
