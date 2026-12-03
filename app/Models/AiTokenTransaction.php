<?php

namespace App\Models;

use App\Enums\AiFeature;
use App\Enums\AiTokenTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One change of a member's AI token balance. Rows are never edited.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $order_id
 * @property AiTokenTransactionType $type
 * @property AiFeature|null $feature
 * @property int $amount
 * @property int $balance_after
 * @property string|null $idempotency_key
 * @property Carbon|null $created_at
 * @property-read Order|null $order
 */
#[Fillable(['user_id', 'order_id', 'type', 'feature', 'amount', 'balance_after', 'idempotency_key'])]
class AiTokenTransaction extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AiTokenTransactionType::class,
            'feature' => AiFeature::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }
}
