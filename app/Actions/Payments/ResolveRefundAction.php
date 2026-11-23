<?php

namespace App\Actions\Payments;

use App\Enums\MembershipStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Models\Membership;
use App\Models\Order;
use App\Models\ReferralConversion;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveRefundAction
{
    /**
     * Approve or reject a refund. Approval records a transfer the admin already made manually.
     *
     * @throws ValidationException
     */
    public function handle(RefundRequest $refund, User $admin, RefundStatus $decision, ?string $note): void
    {
        DB::transaction(function () use ($refund, $admin, $decision, $note): void {
            $lockedRefund = RefundRequest::query()->whereKey($refund->id)->lockForUpdate()->firstOrFail();

            if ($lockedRefund->status !== RefundStatus::Pending) {
                throw ValidationException::withMessages(['refund' => 'Refund ini sudah diproses.']);
            }

            $lockedRefund->update([
                'status' => $decision,
                'admin_note' => $note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            if ($decision !== RefundStatus::Approved) {
                return;
            }

            Order::query()->whereKey($lockedRefund->order_id)->update(['status' => OrderStatus::Refunded]);
            $membershipIds = Membership::query()->where('order_id', $lockedRefund->order_id)->pluck('id');

            Membership::query()
                ->where(fn ($query) => $query->whereKey($membershipIds)->orWhereIn('parent_membership_id', $membershipIds))
                ->update(['status' => MembershipStatus::Revoked, 'revoked_at' => now()]);

            ReferralConversion::query()->where('order_id', $lockedRefund->order_id)->update(['status' => 'reversed']);
        });
    }
}
