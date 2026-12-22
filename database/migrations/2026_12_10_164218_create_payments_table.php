
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();

            $table->integer('order_id');
            $table->decimal('amount', 10, 2);

            $table->string('method', 50)->nullable();
            $table->string('status', 50)->nullable()->default('pending');

            $table->timestamp('created_at')
                  ->nullable()
                  ->useCurrent();

            $table->foreign('order_id')
                  ->references('id')->on('orders');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
