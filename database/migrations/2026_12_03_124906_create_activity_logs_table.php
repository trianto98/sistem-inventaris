<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('module', 50);

            $table->string('action', 100);

            $table->text('description');

            $table->nullableMorphs('subject');

            $table->jsonb('old_values')->nullable();

            $table->jsonb('new_values')->nullable();

            $table->ipAddress('ip_address')->nullable();

            $table->text('user_agent')->nullable();

            $table->timestamp('occurred_at')->useCurrent();

            $table->timestamps();

            $table->index(['actor_id', 'occurred_at']);

            $table->index(['module', 'occurred_at']);

            $table->index(['action', 'occurred_at']);

            $table->index('occurred_at');
        });

        DB::statement('
            ALTER TABLE activity_logs
            ADD CONSTRAINT activity_logs_valid_subject
            CHECK (
                (subject_type IS NULL AND subject_id IS NULL)
                OR
                (
                    subject_type IS NOT NULL
                    AND subject_id IS NOT NULL
                    AND subject_id > 0
                )
            )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
