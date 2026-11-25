<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('language');
            $table->text('description')->nullable();
            $table->unsignedInteger('new_cards_per_day')->default(20);
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->string('word');
            $table->string('romanized')->nullable();
            $table->string('translation');
            $table->string('part_of_speech')->nullable();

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

            $table->index(['deck_id', 'state', 'due_at']);
            $table->index(['deck_id', 'word']);
        });

        Schema::create('review_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('state_before');
            $table->timestamp('due_after');
            $table->timestamp('reviewed_at');

            $table->index(['card_id', 'reviewed_at']);
        });

        Schema::create('generated_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->json('content');
            $table->text('rendered');
            $table->string('model');
            $table->timestamps();

            $table->unique(['card_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_sections');
        Schema::dropIfExists('review_logs');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('decks');
    }
};
