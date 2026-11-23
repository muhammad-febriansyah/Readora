<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $affiliate_id
 * @property int $amount
 * @property string $bank_name
 * @property string $account_number
 * @property string $account_holder
 * @property WithdrawalStatus $status
 * @property string|null $admin_note
 * @property int|null $processed_by
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property-read Affiliate $affiliate
 */
#[Fillable(['affiliate_id', 'amount', 'bank_name', 'account_number', 'account_holder', 'status', 'admin_note', 'processed_by', 'processed_at'])]
#[Hidden(['account_number', 'account_holder'])]
class WithdrawalRequest extends Model
{
    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'account_number' => 'encrypted',
            'account_holder' => 'encrypted',
            'status' => WithdrawalStatus::class,
            'processed_at' => 'datetime',
        ];
    }
}
