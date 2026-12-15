<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// DA-22 (Credential) and DA-23 (Invitation, ConsentRecord) of URS_SRS_F5. Uuid keys (ADR-004).
return new class extends Migration
{
    public function up(): void
    {
        // One row per user. Never returned by any interface. The two-factor columns stay empty until the launch account.
        Schema::create('credentials', function (Blueprint $table) {
            $table->foreignUuid('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->string('password_hash');
            $table->string('hash_algorithm', 20)->default('argon2id');
            $table->timestamp('password_changed_at');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->text('totp_secret_encrypted')->nullable();
            $table->boolean('totp_enabled')->default(false);
            $table->text('recovery_codes_hash')->nullable();
            $table->timestamps();
        });

        // The code itself is never stored, only its hash. Single use (used_at), valid 7 days (expires_at).
        Schema::create('invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code_hash', 64)->unique();
            $table->foreignUuid('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('expires_at');
            $table->foreignUuid('used_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('used_at')->nullable();
        });
        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_used_pair CHECK ((used_by IS NULL) = (used_at IS NULL))');

        // Insert only; withdrawal sets withdrawn_at. R1 has the purpose CORE only (SD-F5-12).
        Schema::create('consent_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 30);
            $table->unsignedSmallInteger('text_version');
            $table->string('language', 2);
            $table->timestamp('accepted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->index(['user_id', 'purpose']);
        });
        DB::statement("ALTER TABLE consent_records ADD CONSTRAINT consent_purpose_check CHECK (purpose IN ('CORE', 'SERVICE_EMAILS'))");
        DB::statement("ALTER TABLE consent_records ADD CONSTRAINT consent_language_check CHECK (language IN ('en', 'ms'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('credentials');
    }
};
