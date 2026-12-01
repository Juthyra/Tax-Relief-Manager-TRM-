<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// ADR-004 point 8: tests run on PostgreSQL, in a separate database from development data.
class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_on_postgresql_in_the_test_database(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('trm_test', DB::connection()->getDatabaseName());
    }

    public function test_migrations_are_applied(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }
}
