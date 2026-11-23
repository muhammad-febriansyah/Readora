<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $affiliate_id
 * @property int $order_id
 * @property int $order_total
 * @property int $commission
 * @property string $status
 * @property Carbon $available_at
 */
#[Fillable(['affiliate_id', 'order_id', 'order_total', 'commission', 'status', 'available_at'])]
class ReferralConversion extends Model
{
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
