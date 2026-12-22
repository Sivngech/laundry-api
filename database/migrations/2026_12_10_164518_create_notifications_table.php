
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();

            $table->integer('user_id');

            $table->string('title', 150);
            $table->text('message')->nullable();
            $table->dateTime('read_at')->nullable();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
