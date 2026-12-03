<?php

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Totals, trends, and breakdowns of orders created in a date range.
 *
 * @phpstan-type ReportFilters array{from: CarbonImmutable, to: CarbonImmutable, status: string|null, plan: int|null, search: string|null}
 */
class TransactionReportRepository
{
    /**
     * Ranges longer than this are grouped per month instead of per day.
     */
    private const int DAILY_LIMIT_DAYS = 62;

    /**
     * Orders matching the report filters, newest first.
     *
     * @param  ReportFilters  $filters
     * @return Builder<Order>
     */
    public function orders(array $filters): Builder
    {
        return $this->filtered($filters)
            ->select('orders.*')
            ->addSelect(['provider' => Payment::query()->select('provider')->whereColumn('order_id', 'orders.id')->latest('id')->limit(1)])
            ->with(['user:id,name,email', 'plan:id,name', 'aiTopUpPackage:id,name', 'coupon:id,code'])
            ->latest('orders.created_at')
            ->latest('orders.id');
    }

    /**
     * @param  ReportFilters  $filters
     * @return array{orders: int, paid: int, pending: int, unpaid: int, refunded: int, gross: int, discount: int, net: int, refunded_amount: int, average: int, conversion: float|null}
     */
    public function summary(array $filters): array
    {
        $paid = OrderStatus::Paid->value;
        $refunded = OrderStatus::Refunded->value;

        $row = $this->filtered($filters)
            ->toBase()
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as paid', [$paid])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [OrderStatus::Pending->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as unpaid', [OrderStatus::Failed->value, OrderStatus::Expired->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as refunded', [$refunded])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN subtotal ELSE 0 END) as gross', [$paid, $refunded])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN discount ELSE 0 END) as discount', [$paid, $refunded])
            ->selectRaw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as net', [$paid])
            ->selectRaw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as refunded_amount', [$refunded])
            ->first();

        $orders = (int) ($row->orders ?? 0);
        $paidCount = (int) ($row->paid ?? 0);
        $refundedCount = (int) ($row->refunded ?? 0);
        $net = (int) ($row->net ?? 0);

        return [
            'orders' => $orders,
            'paid' => $paidCount,
            'pending' => (int) ($row->pending ?? 0),
            'unpaid' => (int) ($row->unpaid ?? 0),
            'refunded' => $refundedCount,
            'gross' => (int) ($row->gross ?? 0),
            'discount' => (int) ($row->discount ?? 0),
            'net' => $net,
            'refunded_amount' => (int) ($row->refunded_amount ?? 0),
            'average' => $paidCount > 0 ? intdiv($net, $paidCount) : 0,
            'conversion' => $orders > 0 ? round(($paidCount + $refundedCount) / $orders * 100, 1) : null,
        ];
    }

    /**
     * Paid revenue and order count per day, or per month for long ranges, with empty buckets filled in.
     *
     * @param  ReportFilters  $filters
     * @return array{granularity: 'day'|'month', series: list<array{date: string, revenue: int, orders: int, refunded: int}>}
     */
    public function series(array $filters): array
    {
        $isMonthly = $filters['from']->diffInDays($filters['to']) > self::DAILY_LIMIT_DAYS;
        $paid = OrderStatus::Paid->value;
        $refunded = OrderStatus::Refunded->value;

        $daily = $this->filtered($filters)
            ->toBase()
            ->selectRaw('DATE(created_at) as day')
            ->selectRaw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as revenue', [$paid])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as orders', [$paid])
            ->selectRaw('SUM(CASE WHEN status = ? THEN total ELSE 0 END) as refunded', [$refunded])
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy(fn (object $row): string => (string) $row->day);

        $series = [];

        for ($cursor = $filters['from']->startOfDay(); $cursor->lessThanOrEqualTo($filters['to']); $cursor = $cursor->addDay()) {
            $bucket = $isMonthly ? $cursor->format('Y-m') : $cursor->toDateString();
            $day = $daily->get($cursor->toDateString());
            $series[$bucket] ??= ['date' => $bucket, 'revenue' => 0, 'orders' => 0, 'refunded' => 0];
            $series[$bucket]['revenue'] += (int) ($day->revenue ?? 0);
            $series[$bucket]['orders'] += (int) ($day->orders ?? 0);
            $series[$bucket]['refunded'] += (int) ($day->refunded ?? 0);
        }

        return ['granularity' => $isMonthly ? 'month' : 'day', 'series' => array_values($series)];
    }

    /**
     * Paid orders and revenue per membership plan or AI top-up package, highest revenue first.
     *
     * @param  ReportFilters  $filters
     * @return list<array{name: string, orders: int, revenue: int}>
     */
    public function byPlan(array $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->leftJoin('membership_plans', 'membership_plans.id', '=', 'orders.membership_plan_id')
            ->leftJoin('ai_top_up_packages', 'ai_top_up_packages.id', '=', 'orders.ai_top_up_package_id')
            ->where('orders.status', OrderStatus::Paid->value)
            ->selectRaw('COALESCE(membership_plans.name, ai_top_up_packages.name) as name, COUNT(*) as orders, SUM(orders.total) as revenue')
            ->groupBy('membership_plans.id', 'membership_plans.name', 'ai_top_up_packages.id', 'ai_top_up_packages.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn (object $row): array => ['name' => (string) $row->name, 'orders' => (int) $row->orders, 'revenue' => (int) $row->revenue])
            ->all();
    }

    /**
     * Paid orders, discount given, and revenue per coupon code, most used first.
     *
     * @param  ReportFilters  $filters
     * @return list<array{code: string, orders: int, discount: int, revenue: int}>
     */
    public function byCoupon(array $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->join('coupons', 'coupons.id', '=', 'orders.coupon_id')
            ->where('orders.status', OrderStatus::Paid->value)
            ->selectRaw('coupons.code as code, COUNT(*) as orders, SUM(orders.discount) as discount, SUM(orders.total) as revenue')
            ->groupBy('coupons.id', 'coupons.code')
            ->orderByDesc('orders')
            ->limit(10)
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->code, 'orders' => (int) $row->orders, 'discount' => (int) $row->discount, 'revenue' => (int) $row->revenue])
            ->all();
    }

    /**
     * @param  ReportFilters  $filters
     * @return Builder<Order>
     */
    private function filtered(array $filters): Builder
    {
        return Order::query()
            ->whereBetween('orders.created_at', [$filters['from']->startOfDay(), $filters['to']->endOfDay()])
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('orders.status', $status))
            ->when($filters['plan'], fn (Builder $query, int $plan) => $query->where('orders.membership_plan_id', $plan))
            ->when($filters['search'], function (Builder $query, string $search): void {
                $pattern = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $query) => $query
                    ->whereLike('orders.order_number', $pattern)
                    ->orWhereHas('user', fn (Builder $query) => $query->whereLike('email', $pattern)->orWhereLike('name', $pattern)));
            });
    }
}
