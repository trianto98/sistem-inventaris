<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();

            $table->string('return_number', 50)->unique();

            $table->foreignId('loan_id')
                ->constrained('loans')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('return_date');

            $table->text('notes')->nullable();

            $table->string('status', 30)->default('pending');

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('rejected_at')->nullable();

            $table->text('rejection_reason')->nullable();

            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->unique(['id', 'loan_id']);

            $table->index(['loan_id', 'status']);

            $table->index(['user_id', 'status']);

            $table->index(['status', 'return_date']);
        });

        DB::statement("
            ALTER TABLE returns
            ADD CONSTRAINT returns_valid_status
            CHECK (
                status IN (
                    'pending',
                    'approved',
                    'rejected',
                    'cancelled'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
