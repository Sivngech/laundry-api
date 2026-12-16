<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Intentionally empty.
 *
 * The `users` table is owned by the team database schema (Dump20261215.sql)
 * and must never be created, altered or dropped by Laravel migrations.
 *
 * The Laravel support tables `password_reset_tokens` and `sessions`, which
 * this migration originally created, are now managed exclusively by
 * 2026_12_16_000000_create_auth_support_tables.php.
 *
 * This file is kept (not deleted) because its name is already recorded in
 * the `migrations` table of khmer_laundry_local.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // No-op: the team database owns the users table.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: never drop the team-owned users table.
    }
};
