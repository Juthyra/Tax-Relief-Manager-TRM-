<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The reserved SYSTEM user (ERD-F0 rule 13). */
    public const SYSTEM_USER_ID = '00000000-0000-7000-8000-000000000001';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            // ADR-004 item 3: uuid primary keys. F5 owns email, role, status and the credential; F0 writes name and language.
            $table->uuid('id')->primary();
            $table->string('name')->nullable();          // empty until the first profile step (TC-F0-01)
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();      // the SYSTEM user has no credential
            $table->string('role')->default('user');
            $table->string('status')->default('active');
            $table->string('language', 2)->nullable();   // en or ms
            $table->rememberToken();
            $table->timestamps();
        });

        // ERD-F0 rule 12.
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('user', 'admin', 'system'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_language_check CHECK (language IN ('en', 'ms'))");

        // ERD-F0 rule 13, SD-F5-20: one reserved SYSTEM row, a fixed id in UUID v7 form, no credential.
        DB::table('users')->insert([
            'id' => self::SYSTEM_USER_ID,
            'name' => 'SYSTEM',
            'email' => 'system@trm.invalid',
            'password' => null,
            'role' => 'system',
            'status' => 'disabled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
