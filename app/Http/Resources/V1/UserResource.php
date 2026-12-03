<?php

namespace App\Http\Resources\V1;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Membership|null $membership */
        $membership = $this->memberships()
            ->currentlyActive()
            ->with('plan:id,slug,name')
            ->latest('starts_at')
            ->first(['id', 'membership_plan_id', 'starts_at', 'ends_at']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'avatar_url' => $this->avatar_url,
            'has_accepted_community_rules' => $this->community_rules_accepted_at !== null,
            'is_email_verified' => $this->email_verified_at !== null,
            'membership' => $membership === null ? null : [
                'plan' => ['slug' => $membership->plan->slug, 'name' => $membership->plan->name],
                'starts_at' => $membership->starts_at->toIso8601String(),
                'ends_at' => $membership->ends_at?->toIso8601String(),
                'is_lifetime' => $membership->ends_at === null,
            ],
        ];
    }
}
