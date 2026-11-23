<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $membership_id
 * @property string $code
 * @property int|null $redeemed_by
 * @property Carbon|null $redeemed_at
 * @property-read Membership $membership
 */
#[Fillable(['membership_id', 'code', 'redeemed_by', 'redeemed_at'])]
class MembershipInvite extends Model
{
    /**
     * @return BelongsTo<Membership, $this>
     */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['redeemed_at' => 'datetime'];
    }
}
