<?php

namespace App\Models;

use App\Enums\AffiliateStatus;
use App\Enums\RefundStatus;
use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $code
 * @property int $commission_percent
 * @property AffiliateStatus $status
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'code', 'commission_percent', 'status'])]
class Affiliate extends Model
{
    public const int MINIMUM_WITHDRAWAL = 50000;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ReferralConversion, $this>
     */
    public function conversions(): HasMany
    {
        return $this->hasMany(ReferralConversion::class);
    }

    /**
     * @return HasMany<WithdrawalRequest, $this>
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    /**
     * Earned commission that passed the refund window, minus money already requested.
     */
    public function availableBalance(): int
    {
        $earned = (int) $this->conversions()
            ->where('status', 'earned')
            ->where('available_at', '<=', now())
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('refund_requests')
                ->whereColumn('refund_requests.order_id', 'referral_conversions.order_id')
                ->where('refund_requests.status', RefundStatus::Pending->value))
            ->sum('commission');
        $withdrawn = (int) $this->withdrawals()->whereIn('status', [WithdrawalStatus::Pending, WithdrawalStatus::Paid])->sum('amount');

        return max(0, $earned - $withdrawn);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'commission_percent' => 'integer',
            'status' => AffiliateStatus::class,
        ];
    }
}
