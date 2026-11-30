<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_id')->nullable()->constrained()->nullOnDelete();
            $table->string('language');
            $table->string('title');
            $table->string('source');
            $table->string('topic')->nullable();
            $table->string('level')->nullable();
            $table->text('body');
            $table->text('romanized')->nullable();
            $table->text('translation')->nullable();
            $table->json('tokens');
            $table->string('model')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passages');
    }
};
