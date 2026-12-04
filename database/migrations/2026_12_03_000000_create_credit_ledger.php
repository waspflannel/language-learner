<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credits: each review log keeps the model's recall chance from before the answer (null on an item's first review
 * or when the sidecar was down), and the ledger holds one signed row per earn (+) or spend (-). Balance = SUM(amount).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['review_logs', 'script_review_logs'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->double('recall_before')->nullable();
            });
        }

        Schema::create('credit_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Earn rows point at the review that paid them. Null on spend rows, and after `--wipe-history`
            // deletes the logs: credits already earned stay earned.
            $table->foreignId('review_log_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('script_review_log_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->json('breakdown')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_ledger');

        foreach (['review_logs', 'script_review_logs'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('recall_before');
            });
        }
    }
};
