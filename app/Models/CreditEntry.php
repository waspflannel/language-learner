<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One row of the credit ledger. `amount` is signed: earn rows are positive, spend rows negative.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $review_log_id
 * @property int|null $script_review_log_id
 * @property float $amount
 * @property string $description
 * @property array{base: float, bonus: float, recall_before: float|null}|null $breakdown
 * @property Carbon|null $created_at
 */
#[Table('credit_ledger')]
#[Fillable(['review_log_id', 'script_review_log_id', 'amount', 'description', 'breakdown'])]
class CreditEntry extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'breakdown' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
