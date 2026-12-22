
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();

            $table->integer('user_id');
            $table->integer('address_id');

            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('status', 50)->default('pending');

            $table->dateTime('pickup_date')->nullable();
            $table->dateTime('delivery_date')->nullable();

            $table->timestamp('created_at')
                  ->nullable()
                  ->useCurrent();

            $table->foreign('user_id')
                  ->references('id')->on('users');

            $table->foreign('address_id')
                  ->references('id')->on('addresses');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
