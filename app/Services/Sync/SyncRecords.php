<?php

namespace App\Services\Sync;

use App\Models\Card;
use App\Models\CreditEntry;
use App\Models\Deck;
use App\Models\GeneratedSection;
use App\Models\Passage;
use App\Models\ReviewLog;
use App\Models\ScriptReview;
use App\Models\ScriptReviewLog;
use App\Models\User;
use App\Services\Auth\SingleUser;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * What syncs and how a row turns into a payload and back. Payloads reference other rows by uuid (deck_uuid,
 * card_uuid, ...), never by local id. `columns` are editable (can conflict), `owned` are origin-owned (always
 * overwritten by a pull), `refs` map a payload uuid field to a local foreign key.
 *
 * Tables are listed parents first: pull applies and push accepts them in this order, so a reference always
 * resolves. `settings` is the single user's study settings, under the fixed uuid SETTINGS_UUID.
 *
 * @phpstan-type TableSpec array{model: class-string<Model>, kind: 'editable'|'append', columns: list<string>, owned: list<string>, refs: array<string, array{string, class-string<Model>}>}
 */
class SyncRecords
{
    public const SETTINGS_UUID = 'settings';

    private const SCHEDULE = ['state', 'step', 'due_at', 'last_reviewed_at', 'reps', 'lapses', 'needs_reschedule'];

    private const LOG = ['rating', 'state_before', 'due_after', 'reviewed_at', 'duration_ms', 'recall_before'];

    /** @var array<string, TableSpec> */
    private const TABLES = [
        'settings' => ['model' => User::class, 'kind' => 'editable', 'columns' => ['desired_retention'], 'owned' => [], 'refs' => []],
        'decks' => ['model' => Deck::class, 'kind' => 'editable', 'columns' => ['name', 'language', 'description', 'new_cards_per_day'], 'owned' => [], 'refs' => []],
        'cards' => ['model' => Card::class, 'kind' => 'editable', 'columns' => ['word', 'romanized', 'translation', 'part_of_speech'], 'owned' => self::SCHEDULE, 'refs' => ['deck_uuid' => ['deck_id', Deck::class]]],
        'generated_sections' => ['model' => GeneratedSection::class, 'kind' => 'editable', 'columns' => ['type', 'content', 'rendered', 'model'], 'owned' => [], 'refs' => ['card_uuid' => ['card_id', Card::class]]],
        'passages' => ['model' => Passage::class, 'kind' => 'editable', 'columns' => ['language', 'title', 'source', 'topic', 'level', 'body', 'romanized', 'translation', 'tokens', 'model', 'read_at'], 'owned' => [], 'refs' => ['deck_uuid' => ['deck_id', Deck::class]]],
        'script_reviews' => ['model' => ScriptReview::class, 'kind' => 'editable', 'columns' => ['language_key', 'item_key'], 'owned' => self::SCHEDULE, 'refs' => []],
        'review_logs' => ['model' => ReviewLog::class, 'kind' => 'append', 'columns' => self::LOG, 'owned' => [], 'refs' => ['card_uuid' => ['card_id', Card::class]]],
        'script_review_logs' => ['model' => ScriptReviewLog::class, 'kind' => 'append', 'columns' => self::LOG, 'owned' => [], 'refs' => ['script_review_uuid' => ['script_review_id', ScriptReview::class]]],
        'credit_ledger' => ['model' => CreditEntry::class, 'kind' => 'append', 'columns' => ['amount', 'description', 'breakdown', 'created_at'], 'owned' => [], 'refs' => [
            'review_log_uuid' => ['review_log_id', ReviewLog::class],
            'script_review_log_uuid' => ['script_review_log_id', ScriptReviewLog::class],
        ]],
    ];

    public function __construct(private SingleUser $singleUser) {}

    /**
     * @return list<string>
     */
    public function tables(): array
    {
        return array_keys(self::TABLES);
    }

    public function exists(string $table): bool
    {
        return isset(self::TABLES[$table]);
    }

    public function isEditable(string $table): bool
    {
        return self::TABLES[$table]['kind'] === 'editable';
    }

    /**
     * Local columns whose change is a user edit: what marks a client row dirty and bumps origin's version.
     *
     * @return list<string>
     */
    public static function editableColumns(Model $model): array
    {
        $spec = self::TABLES[self::tableOf($model)] ?? null;

        if ($spec === null || $spec['kind'] !== 'editable') {
            return [];
        }

        return [...$spec['columns'], ...array_column(array_values($spec['refs']), 0)];
    }

    public static function tableOf(Model $model): string
    {
        return $model instanceof User ? 'settings' : $model->getTable();
    }

    /**
     * Every row of a table, tombstones included.
     *
     * @return Builder<Model>
     */
    public function query(string $table): Builder
    {
        return $this->blankModel($table)->newQueryWithoutScopes();
    }

    public function find(string $table, string $uuid): ?Model
    {
        if ($table === 'settings') {
            return $this->singleUser->user();
        }

        return $this->query($table)->where('uuid', $uuid)->first();
    }

    /**
     * A row as it travels: uuid, version, tombstone flag and the payload data.
     *
     * @return array{table: string, uuid: string, version: int, sync_seq: int, deleted: bool, data: array<string, mixed>}
     */
    public function toChange(string $table, Model $model): array
    {
        return [
            'table' => $table,
            'uuid' => $table === 'settings' ? self::SETTINGS_UUID : $model->getAttribute('uuid'),
            'version' => (int) $model->getAttribute('version'),
            'sync_seq' => (int) $model->getAttribute('sync_seq'),
            'deleted' => $model->getAttribute('deleted_at') !== null,
            'data' => $this->toData($table, $model),
        ];
    }

    /**
     * Payload data: every editable and origin-owned column, with foreign keys as uuids.
     *
     * @return array<string, mixed>
     */
    public function toData(string $table, Model $model): array
    {
        $spec = self::TABLES[$table];
        $attributes = $model->attributesToArray();
        $data = [];

        foreach ([...$spec['columns'], ...$spec['owned']] as $column) {
            $data[$column] = $attributes[$column] ?? null;
        }

        foreach ($spec['refs'] as $field => [$foreignKey, $parent]) {
            $id = $model->getAttribute($foreignKey);
            $data[$field] = $id === null ? null : $parent::query()->withoutGlobalScopes()->whereKey($id)->value('uuid');
        }

        // Round-trip through JSON so a local payload compares equal to one that came over the wire.
        return json_decode((string) json_encode($data), true);
    }

    /**
     * Only the editable part of a payload, the part a conflict is about.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function editableData(string $table, array $data): array
    {
        $spec = self::TABLES[$table];

        return array_intersect_key($data, array_flip([...$spec['columns'], ...array_keys($spec['refs'])]));
    }

    /**
     * Write payload data onto a row (new or existing) without saving it. $withOwned also writes origin-owned
     * columns; origin passes false so a client can never set a schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function fill(string $table, Model $model, array $data, bool $withOwned): Model
    {
        $spec = self::TABLES[$table];
        $columns = $withOwned ? [...$spec['columns'], ...$spec['owned']] : $spec['columns'];

        foreach ($columns as $column) {
            if (array_key_exists($column, $data)) {
                $model->setAttribute($column, $this->localValue($model, $column, $data[$column]));
            }
        }

        foreach ($spec['refs'] as $field => [$foreignKey, $parent]) {
            $model->setAttribute($foreignKey, $this->localId($parent, $data[$field] ?? null));
        }

        if (in_array($table, ['decks', 'passages', 'script_reviews', 'credit_ledger'], true)) {
            $model->setAttribute('user_id', $this->singleUser->user()->id);
        }

        return $model;
    }

    public function newModel(string $table, string $uuid): Model
    {
        $model = $this->blankModel($table);
        $model->setAttribute('uuid', $uuid);

        return $model;
    }

    private function blankModel(string $table): Model
    {
        return new (self::TABLES[$table]['model']);
    }

    /**
     * Payload timestamps are ISO 8601 in UTC; store them in the app timezone like every other date column.
     */
    private function localValue(Model $model, string $column, mixed $value): mixed
    {
        $isDate = in_array($column, $model->getDates(), true) || ($model->getCasts()[$column] ?? null) === 'datetime';

        if ($isDate && is_string($value)) {
            return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
        }

        return $value;
    }

    /**
     * @param  class-string<Model>  $parent
     */
    private function localId(string $parent, ?string $uuid): ?int
    {
        if ($uuid === null) {
            return null;
        }

        $id = $parent::query()->withoutGlobalScopes()->where('uuid', $uuid)->value('id');

        if ($id === null) {
            throw new RuntimeException("Sync references a missing {$parent} ({$uuid}).");
        }

        return (int) $id;
    }
}
