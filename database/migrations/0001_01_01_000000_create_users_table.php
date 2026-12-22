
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
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();

            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('password', 255);
            $table->string('role', 20);

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
