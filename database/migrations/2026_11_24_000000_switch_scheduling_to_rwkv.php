<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FSRS is gone: RWKV keeps its memory model in the sidecar, so the per-card stability and difficulty columns go.
 * Answer durations are a model input from now on, and `needs_reschedule` marks items that got the
 * conservative fallback interval while the sidecar was down.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['cards', 'script_reviews'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['stability', 'difficulty']);
                $table->boolean('needs_reschedule')->default(false);
            });
        }

        foreach (['review_logs', 'script_review_logs'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedInteger('duration_ms')->nullable();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->double('desired_retention')->default(0.9);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('desired_retention');
        });

        foreach (['review_logs', 'script_review_logs'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('duration_ms');
            });
        }

        foreach (['cards', 'script_reviews'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('needs_reschedule');
                $table->double('stability')->nullable();
                $table->double('difficulty')->nullable();
            });
        }
    }
};
