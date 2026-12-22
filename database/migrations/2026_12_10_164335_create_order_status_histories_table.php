
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();

            $table->integer('order_id');

            $table->string('status', 50);

            $table->timestamp('changed_at')
                  ->nullable()
                  ->useCurrent();

            $table->foreign('order_id')
                  ->references('id')
                  ->on('orders');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
