<?php

namespace App\Models;

use App\Enums\AffiliateStatus;
use App\Enums\RefundStatus;
use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $code
 * @property int $commission_percent
 * @property AffiliateStatus $status
 * @property Carbon|null $terms_accepted_at When the member agreed to say that they earn from their code.
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'code', 'commission_percent', 'status', 'terms_accepted_at'])]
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
     * Earned commission that is not withdrawable yet: inside the refund window, or held while a refund is decided.
     */
    public function pendingBalance(): int
    {
        return (int) $this->conversions()
            ->where('status', 'earned')
            ->where(fn ($query) => $query
                ->where('available_at', '>', now())
                ->orWhereExists(fn ($query) => $this->pendingRefund($query)))
            ->sum('commission');
    }

    /**
     * Earned commission that passed the refund window, minus money already requested.
     */
    public function availableBalance(): int
    {
        $earned = (int) $this->conversions()
            ->where('status', 'earned')
            ->where('available_at', '<=', now())
            ->whereNotExists(fn ($query) => $this->pendingRefund($query))
            ->sum('commission');
        $withdrawn = (int) $this->withdrawals()->whereIn('status', [WithdrawalStatus::Pending, WithdrawalStatus::Paid])->sum('amount');

        return max(0, $earned - $withdrawn);
    }

    /**
     * A refund that is still being decided for the order of a conversion.
     *
     * @param  Builder  $query
     */
    private function pendingRefund($query): void
    {
        $query->selectRaw('1')
            ->from('refund_requests')
            ->whereColumn('refund_requests.order_id', 'referral_conversions.order_id')
            ->where('refund_requests.status', RefundStatus::Pending->value);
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
            'terms_accepted_at' => 'datetime',
        ];
    }
}
