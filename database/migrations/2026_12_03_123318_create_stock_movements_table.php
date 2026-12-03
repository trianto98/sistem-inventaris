<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_id')
                ->constrained('stocks')
                ->restrictOnDelete();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('loan_detail_id')
                ->nullable()
                ->constrained('loan_details')
                ->restrictOnDelete();

            $table->foreignId('return_detail_id')
                ->nullable()
                ->constrained('return_details')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->integer('total_before');
            $table->integer('total_after');

            $table->integer('available_before');
            $table->integer('available_after');

            $table->text('notes')->nullable();

            $table->timestamp('occurred_at')->useCurrent();

            $table->timestamps();

            $table->index(['stock_id', 'occurred_at']);
            $table->index(['type', 'occurred_at']);
            $table->index('actor_id');

            $table->unique('loan_detail_id');
            $table->unique('return_detail_id');
        });

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_valid_type
            CHECK (
                type IN (
                    'opening',
                    'stock_in',
                    'stock_out',
                    'loan',
                    'return',
                    'adjustment'
                )
            )
        ");

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_valid_quantities
            CHECK (
                total_before >= 0
                AND total_after >= 0
                AND available_before >= 0
                AND available_after >= 0
                AND available_before <= total_before
                AND available_after <= total_after
            )
        ');

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_valid_reference
            CHECK (
                (
                    type = 'loan'
                    AND loan_detail_id IS NOT NULL
                    AND return_detail_id IS NULL
                )
                OR
                (
                    type = 'return'
                    AND return_detail_id IS NOT NULL
                    AND loan_detail_id IS NULL
                )
                OR
                (
                    type IN (
                        'opening',
                        'stock_in',
                        'stock_out',
                        'adjustment'
                    )
                    AND loan_detail_id IS NULL
                    AND return_detail_id IS NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_valid_direction
            CHECK (
                (
                    type = 'opening'
                    AND total_before = 0
                    AND available_before = 0
                )
                OR
                (
                    type = 'stock_in'
                    AND total_after > total_before
                    AND total_after - total_before =
                        available_after - available_before
                )
                OR
                (
                    type = 'stock_out'
                    AND total_after < total_before
                    AND total_after - total_before =
                        available_after - available_before
                )
                OR
                (
                    type = 'loan'
                    AND total_after = total_before
                    AND available_after < available_before
                )
                OR
                (
                    type = 'return'
                    AND total_after = total_before
                    AND available_after > available_before
                )
                OR
                (
                    type = 'adjustment'
                    AND total_after <> total_before
                    AND total_after - total_before =
                        available_after - available_before
                )
            )
        ");

        DB::statement("
            CREATE UNIQUE INDEX stock_movements_one_opening
            ON stock_movements (stock_id)
            WHERE type = 'opening'
        ");

        // Mencatat saldo awal stok yang sudah tersedia
        // sebelum tabel stock_movements dibuat.

        $now = now();

        DB::table('stocks')
            ->orderBy('id')
            ->chunkById(500, function ($stocks) use ($now) {
                $movements = [];

                foreach ($stocks as $stock) {
                    $movements[] = [
                        'stock_id' => $stock->id,
                        'type' => 'opening',
                        'total_before' => 0,
                        'total_after' => $stock->quantity_total,
                        'available_before' => 0,
                        'available_after' => $stock->quantity_available,
                        'notes' => 'Saldo awal saat audit stok diaktifkan.',
                        'occurred_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('stock_movements')->insert($movements);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
