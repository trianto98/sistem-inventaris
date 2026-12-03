<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->integer('quantity_total')->default(0);

            $table->integer('quantity_available')->default(0);

            $table->integer('minimum_stock')->default(0);

            $table->timestamps();

            $table->unique(['item_id', 'warehouse_id']);

            $table->index('warehouse_id');
        });

        DB::statement('
            ALTER TABLE stocks
            ADD CONSTRAINT stocks_quantity_total_nonnegative
            CHECK (quantity_total >= 0)
        ');

        DB::statement('
            ALTER TABLE stocks
            ADD CONSTRAINT stocks_quantity_available_nonnegative
            CHECK (quantity_available >= 0)
        ');

        DB::statement('
            ALTER TABLE stocks
            ADD CONSTRAINT stocks_available_not_exceed_total
            CHECK (quantity_available <= quantity_total)
        ');

        DB::statement('
            ALTER TABLE stocks
            ADD CONSTRAINT stocks_minimum_stock_nonnegative
            CHECK (minimum_stock >= 0)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
