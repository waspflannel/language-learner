<?php

use App\Models\GeneratedSection;
use App\Models\ScriptReview;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Git-like sync between one origin and its clients. Every synced row gets a uuid (what payloads reference instead
 * of local ids), a version (bumped by origin on each edit), a sync_seq (origin's global write counter; pull asks
 * for rows above a cursor) and a dirty flag (client rows changed since the last push). Editable tables switch to
 * soft deletes so a delete can travel as a tombstone.
 */
return new class extends Migration
{
    private const EDITABLE = ['decks', 'cards', 'generated_sections', 'passages', 'script_reviews'];

    private const APPEND_ONLY = ['review_logs', 'script_review_logs', 'credit_ledger'];

    public function up(): void
    {
        Schema::create('sync_sequence', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('value')->default(0);
        });
        DB::table('sync_sequence')->insert(['id' => 1, 'value' => 0]);

        foreach ([...self::EDITABLE, ...self::APPEND_ONLY, 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->char('uuid', 36)->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('sync_seq')->default(0)->index();
                $table->boolean('dirty')->default(false);

                if (in_array($name, self::EDITABLE, true)) {
                    $table->softDeletes();
                }
            });

            $this->backfill($name);

            Schema::table($name, fn (Blueprint $table) => $table->unique('uuid'));
        }

        Schema::create('sync_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pulled_cursor')->default(0);
            $table->unsignedInteger('pending_pull')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->text('origin_url')->nullable();
            $table->text('api_key')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_conflicts', function (Blueprint $table) {
            $table->id();
            $table->string('table');
            $table->char('uuid', 36);
            $table->unsignedInteger('base_version');
            $table->json('server_data');
            $table->json('client_data');
            $table->timestamps();
            $table->unique(['table', 'uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_conflicts');
        Schema::dropIfExists('sync_states');

        foreach ([...self::EDITABLE, ...self::APPEND_ONLY, 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropUnique(['uuid']);
                $table->dropIndex(['sync_seq']);
                $table->dropColumn(['uuid', 'version', 'sync_seq', 'dirty']);

                if (in_array($name, self::EDITABLE, true)) {
                    $table->dropSoftDeletes();
                }
            });
        }

        Schema::dropIfExists('sync_sequence');
    }

    /**
     * Existing rows get a uuid and a sync_seq (so a copied database can serve as origin), and start dirty so a
     * client's first push uploads them. Earn rows are origin-owned and never pushed.
     */
    private function backfill(string $name): void
    {
        DB::table($name)->orderBy('id')->each(function (object $row) use ($name) {
            $seq = DB::table('sync_sequence')->where('id', 1)->value('value') + 1;
            DB::table('sync_sequence')->where('id', 1)->update(['value' => $seq]);

            DB::table($name)->where('id', $row->id)->update([
                'uuid' => match ($name) {
                    'script_reviews' => ScriptReview::uuidFor($row->language_key, $row->item_key),
                    'generated_sections' => GeneratedSection::uuidFor((string) DB::table('cards')->where('id', $row->card_id)->value('uuid'), $row->type),
                    default => (string) Str::uuid(),
                },
                'sync_seq' => $seq,
                'dirty' => ! ($name === 'credit_ledger' && $row->amount > 0),
            ]);
        });

        // Earn rows share their review log's uuid, so origin's recomputed earn overwrites the local one on pull.
        if ($name === 'credit_ledger') {
            foreach (['review_log_id' => 'review_logs', 'script_review_log_id' => 'script_review_logs'] as $column => $logs) {
                DB::table('credit_ledger')->whereNotNull($column)->update([
                    'uuid' => DB::raw("(select uuid from {$logs} where {$logs}.id = credit_ledger.{$column})"),
                ]);
            }
        }
    }
};
