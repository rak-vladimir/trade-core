<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->decimal('quantity', 20, 4);
            $table->decimal('unit_price', 20, 4);
            $table->decimal('total_price', 20, 4);

            $table->timestamps();

            $table->index(['order_id', 'product_id']);
        });

        DB::statement('
            ALTER TABLE order_items
            ADD CONSTRAINT order_items_quantity_positive_check
                CHECK (quantity > 0),
            ADD CONSTRAINT order_items_unit_price_non_negative_check
                CHECK (unit_price >= 0),
            ADD CONSTRAINT order_items_total_price_non_negative_check
                CHECK (total_price >= 0)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
