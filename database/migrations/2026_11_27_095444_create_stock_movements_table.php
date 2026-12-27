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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('from_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('to_warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->string('type', 20);

            $table->decimal('quantity', 20, 4);
            $table->decimal('quantity_before', 20, 4)->nullable();
            $table->decimal('quantity_after', 20, 4)->nullable();

            $table->string('reference')->nullable();
            $table->text('comment')->nullable();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
            $table->index(['from_warehouse_id', 'created_at']);
            $table->index(['to_warehouse_id', 'created_at']);
        });

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_quantity_positive
            CHECK (quantity > 0)
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_type_valid
            CHECK (type IN ('receipt', 'write_off', 'transfer', 'inventory_adjustment'))
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_warehouses_valid
            CHECK (
                (
                    type = 'receipt'
                    AND from_warehouse_id IS NULL
                    AND to_warehouse_id IS NOT NULL
                )
                OR
                (
                    type = 'write_off'
                    AND from_warehouse_id IS NOT NULL
                    AND to_warehouse_id IS NULL
                )
                OR
                (
                    type = 'transfer'
                    AND from_warehouse_id IS NOT NULL
                    AND to_warehouse_id IS NOT NULL
                    AND from_warehouse_id <> to_warehouse_id
                )
                OR
                (
                    type = 'inventory_adjustment'
                    AND (
                        (
                            from_warehouse_id IS NULL
                            AND to_warehouse_id IS NOT NULL
                        )
                        OR
                        (
                            from_warehouse_id IS NOT NULL
                            AND to_warehouse_id IS NULL
                        )
                    )
                )
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_inventory_adjustment_valid
            CHECK (
                (
                    type = 'inventory_adjustment'
                    AND quantity_before IS NOT NULL
                    AND quantity_after IS NOT NULL
                    AND quantity_before >= 0
                    AND quantity_after >= 0
                    AND quantity = ABS(quantity_after - quantity_before)
                    AND (
                        (
                            quantity_after > quantity_before
                            AND from_warehouse_id IS NULL
                            AND to_warehouse_id IS NOT NULL
                        )
                        OR
                        (
                            quantity_after < quantity_before
                            AND from_warehouse_id IS NOT NULL
                            AND to_warehouse_id IS NULL
                        )
                    )
                )
                OR
                (
                    type <> 'inventory_adjustment'
                    AND quantity_before IS NULL
                    AND quantity_after IS NULL
                )
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
