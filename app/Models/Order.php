<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $order_number
 * @property int|null $user_id
 * @property int|null $membership_plan_id
 * @property int|null $ai_top_up_package_id
 * @property int|null $ai_tokens
 * @property int|null $coupon_id
 * @property int|null $affiliate_id
 * @property int $subtotal
 * @property int $discount
 * @property int $total
 * @property string $currency
 * @property OrderStatus $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read MembershipPlan|null $plan
 * @property-read AiTopUpPackage|null $aiTopUpPackage
 * @property-read Coupon|null $coupon
 * @property-read Membership|null $membership
 */
#[Fillable(['order_number', 'user_id', 'membership_plan_id', 'ai_top_up_package_id', 'ai_tokens', 'coupon_id', 'affiliate_id', 'subtotal', 'discount', 'total', 'currency', 'status', 'paid_at', 'expires_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<MembershipPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /**
     * @return BelongsTo<AiTopUpPackage, $this>
     */
    public function aiTopUpPackage(): BelongsTo
    {
        return $this->belongsTo(AiTopUpPackage::class);
    }

    public function isTopUp(): bool
    {
        return $this->ai_top_up_package_id !== null;
    }

    /**
     * Name of the membership plan or AI top-up package that was bought.
     */
    public function itemName(): string
    {
        return $this->plan->name ?? $this->aiTopUpPackage->name ?? '-';
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<Membership, $this>
     */
    public function membership(): HasOne
    {
        return $this->hasOne(Membership::class);
    }

    /**
     * @return HasMany<RefundRequest, $this>
     */
    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ai_tokens' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
