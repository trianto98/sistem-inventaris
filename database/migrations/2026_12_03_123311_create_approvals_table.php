<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('account_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('loan_id')
                ->nullable()
                ->constrained('loans')
                ->restrictOnDelete();

            $table->foreignId('return_id')
                ->nullable()
                ->constrained('returns')
                ->restrictOnDelete();

            $table->foreignId('actor_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('decision', 20);

            $table->text('notes')->nullable();

            $table->timestamp('decided_at')->useCurrent();

            $table->timestamps();

            $table->index('account_user_id');
            $table->index('loan_id');
            $table->index('return_id');
            $table->index('actor_id');
            $table->index(['decision', 'decided_at']);
        });

        DB::statement("
            ALTER TABLE approvals
            ADD CONSTRAINT approvals_valid_decision
            CHECK (decision IN ('approved', 'rejected'))
        ");

        DB::statement('
            ALTER TABLE approvals
            ADD CONSTRAINT approvals_exactly_one_target
            CHECK (
                num_nonnulls(
                    account_user_id,
                    loan_id,
                    return_id
                ) = 1
            )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};
