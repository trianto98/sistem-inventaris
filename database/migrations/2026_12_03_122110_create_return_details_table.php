<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_details', function (Blueprint $table) {
            $table->unique(
                ['id', 'loan_id'],
                'loan_details_id_loan_id_unique'
            );
        });

        Schema::create('return_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('return_id');

            $table->foreignId('loan_id');

            $table->foreignId('loan_detail_id');

            $table->integer('quantity');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['return_id', 'loan_detail_id']);

            $table->index('loan_detail_id');

            $table->foreign(
                ['return_id', 'loan_id'],
                'return_details_return_loan_fk'
            )
                ->references(['id', 'loan_id'])
                ->on('returns')
                ->restrictOnDelete();

            $table->foreign(
                ['loan_detail_id', 'loan_id'],
                'return_details_detail_loan_fk'
            )
                ->references(['id', 'loan_id'])
                ->on('loan_details')
                ->restrictOnDelete();
        });

        DB::statement('
            ALTER TABLE return_details
            ADD CONSTRAINT return_details_quantity_positive
            CHECK (quantity > 0)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('return_details');

        Schema::table('loan_details', function (Blueprint $table) {
            $table->dropUnique(
                'loan_details_id_loan_id_unique'
            );
        });
    }
};
