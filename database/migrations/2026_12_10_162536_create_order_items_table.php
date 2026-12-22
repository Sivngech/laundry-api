
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->increments('id');

            $table->integer('order_id');
            $table->integer('service_id');

            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->foreign('order_id', 'fk_order_items_order')
                ->references('id')
                ->on('orders');

            $table->foreign('service_id', 'fk_order_items_service')
                ->references('id')
                ->on('services');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
