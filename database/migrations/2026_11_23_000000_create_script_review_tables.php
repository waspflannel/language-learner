<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('language_key');
            $table->string('item_key');

            // FSRS scheduling state. State 0 (new) means never studied.
            $table->unsignedTinyInteger('state')->default(0);
            $table->unsignedTinyInteger('step')->nullable();
            $table->double('stability')->nullable();
            $table->double('difficulty')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->unsignedInteger('reps')->default(0);
            $table->unsignedInteger('lapses')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'language_key', 'item_key']);
            $table->index(['user_id', 'language_key', 'state', 'due_at']);
        });

        Schema::create('script_review_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('script_review_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('state_before');
            $table->timestamp('due_after');
            $table->timestamp('reviewed_at');

            $table->index(['script_review_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('script_review_logs');
        Schema::dropIfExists('script_reviews');
    }
};
