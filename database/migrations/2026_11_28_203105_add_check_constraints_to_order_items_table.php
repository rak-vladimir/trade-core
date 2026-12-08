<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE order_items
            ADD CONSTRAINT order_items_quantity_positive_check
                CHECK (quantity > 0),
            ADD CONSTRAINT order_items_unit_price_non_negative_check
                CHECK (unit_price >= 0),
            ADD CONSTRAINT order_items_total_price_non_negative_check
                CHECK (total_price >= 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE order_items
            DROP CONSTRAINT order_items_quantity_positive_check,
            DROP CONSTRAINT order_items_unit_price_non_negative_check,
            DROP CONSTRAINT order_items_total_price_non_negative_check
        ");
    }
};
