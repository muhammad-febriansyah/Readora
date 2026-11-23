<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $membership_plan_id
 * @property int|null $order_id
 * @property int|null $parent_membership_id
 * @property int|null $granted_by
 * @property string|null $note
 * @property MembershipStatus $status
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read MembershipPlan $plan
 * @property-read Order|null $order
 */
#[Fillable(['user_id', 'membership_plan_id', 'order_id', 'parent_membership_id', 'granted_by', 'note', 'status', 'starts_at', 'ends_at', 'revoked_at'])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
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
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The owner's membership when this one is a shared seat.
     *
     * @return BelongsTo<Membership, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'parent_membership_id');
    }

    /**
     * The admin who granted this membership manually.
     *
     * @return BelongsTo<User, $this>
     */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    /**
     * Seats shared with other members under this membership.
     *
     * @return HasMany<Membership, $this>
     */
    public function seatMemberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'parent_membership_id');
    }

    /**
     * @return HasMany<MembershipInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(MembershipInvite::class);
    }

    /**
     * Limit the query to memberships that grant access right now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function currentlyActive(Builder $query): void
    {
        $query->where('status', MembershipStatus::Active)
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
