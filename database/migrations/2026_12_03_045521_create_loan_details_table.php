<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('loan_id')
                ->constrained('loans')
                ->restrictOnDelete();

            $table->foreignId('stock_id')
                ->constrained('stocks')
                ->restrictOnDelete();

            $table->integer('quantity');

            $table->integer('quantity_returned')->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['loan_id', 'stock_id']);

            $table->index('stock_id');
        });

        DB::statement('
            ALTER TABLE loan_details
            ADD CONSTRAINT loan_details_quantity_positive
            CHECK (quantity > 0)
        ');

        DB::statement('
            ALTER TABLE loan_details
            ADD CONSTRAINT loan_details_returned_nonnegative
            CHECK (quantity_returned >= 0)
        ');

        DB::statement('
            ALTER TABLE loan_details
            ADD CONSTRAINT loan_details_returned_not_exceed_quantity
            CHECK (quantity_returned <= quantity)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_details');
    }
};
