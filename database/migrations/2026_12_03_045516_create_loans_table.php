<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();

            $table->string('loan_number', 50)->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('loan_date');

            $table->date('due_date');

            $table->text('purpose');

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

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);

            $table->index(['status', 'due_date']);
        });

        DB::statement("
            ALTER TABLE loans
            ADD CONSTRAINT loans_valid_status
            CHECK (
                status IN (
                    'pending',
                    'approved',
                    'rejected',
                    'cancelled',
                    'partially_returned',
                    'returned'
                )
            )
        ");

        DB::statement('
            ALTER TABLE loans
            ADD CONSTRAINT loans_valid_date_range
            CHECK (due_date >= loan_date)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
