<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $affiliate_id
 * @property int $order_id
 * @property int $order_total
 * @property int $commission
 * @property string $status
 * @property Carbon $available_at
 * @property Carbon|null $created_at
 * @property-read Order $order
 */
#[Fillable(['affiliate_id', 'order_id', 'order_total', 'commission', 'status', 'available_at'])]
class ReferralConversion extends Model
{
    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Refund requests for the same order.
     *
     * @return HasMany<RefundRequest, $this>
     */
    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class, 'order_id', 'order_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_total' => 'integer',
            'commission' => 'integer',
            'available_at' => 'datetime',
        ];
    }
}
