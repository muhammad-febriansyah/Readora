<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\PaymentFailedNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('readora:expire-orders')]
#[Description('Mark unpaid orders past their deadline as expired')]
class ExpireOrdersCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expired = 0;

        Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '<=', now())
            ->select('id')
            ->chunkById(200, function ($orders) use (&$expired): void {
                $orderIds = $orders->modelKeys();

                DB::transaction(function () use ($orderIds, &$expired): void {
                    $expired += Order::query()->whereKey($orderIds)->where('status', OrderStatus::Pending)->update(['status' => OrderStatus::Expired]);
                    Payment::query()->whereIn('order_id', $orderIds)->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Expired]);
                });

                $this->tellPayers($orderIds);
            });

        $this->components->info("{$expired} orders expired.");

        return self::SUCCESS;
    }

    /**
     * Email the readers whose payment page expired. Orders that never reached a payment page were
     * only browsed, so they stay quiet.
     *
     * @param  array<int, int>  $orderIds
     */
    private function tellPayers(array $orderIds): void
    {
        Order::query()
            ->whereKey($orderIds)
            ->where('status', OrderStatus::Expired)
            ->whereHas('payments')
            ->with('user')
            ->get()
            ->each(fn (Order $order) => $order->user?->notify(new PaymentFailedNotification($order)));
    }
}
