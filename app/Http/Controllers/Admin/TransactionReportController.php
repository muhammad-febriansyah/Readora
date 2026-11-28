<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Repositories\TransactionReportRepository;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Transaction report: totals, trend, and breakdowns of orders in a date range, with a CSV export.
 */
class TransactionReportController extends Controller
{
    use ValidatesListFilters;

    /**
     * Longest range one report may cover.
     */
    public const int MAX_RANGE_DAYS = 366;

    public function index(Request $request, TransactionReportRepository $reports): Response
    {
        $filters = $this->reportFilters($request);
        $listFilters = $this->listFilters($request, []);

        return Inertia::render('admin/reports/transactions', [
            'filters' => [
                'from' => $filters['from']->toDateString(),
                'to' => $filters['to']->toDateString(),
                'status' => $filters['status'],
                'plan' => $filters['plan'],
                'search' => $filters['search'],
                'per_page' => $listFilters['per_page'],
            ],
            'summary' => $reports->summary($filters),
            'trend' => $reports->series($filters),
            'byPlan' => $reports->byPlan($filters),
            'byCoupon' => $reports->byCoupon($filters),
            'transactions' => $reports->orders($filters)
                ->paginate($listFilters['per_page'])
                ->withQueryString()
                ->through(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'created_at' => $order->created_at?->toIso8601String(),
                    'paid_at' => $order->paid_at?->toIso8601String(),
                    'status' => $order->status->value,
                    'customer' => $order->user === null ? null : ['name' => $order->user->name, 'email' => $order->user->email],
                    'plan' => $order->plan?->name,
                    'coupon' => $order->coupon?->code,
                    'subtotal' => $order->subtotal,
                    'discount' => $order->discount,
                    'total' => $order->total,
                    'provider' => $order->getAttribute('provider'),
                ]),
            'plans' => MembershipPlan::query()->orderBy('name')->get(['id', 'name'])->map(fn (MembershipPlan $plan): array => ['value' => (string) $plan->id, 'label' => $plan->name])->all(),
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Download the filtered transactions as CSV.
     */
    public function export(Request $request, TransactionReportRepository $reports): StreamedResponse
    {
        $filters = $this->reportFilters($request);
        $fileName = "transaksi-{$filters['from']->toDateString()}-sd-{$filters['to']->toDateString()}.csv";

        return response()->streamDownload(function () use ($reports, $filters): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                return;
            }

            // A byte order mark lets spreadsheet apps read the file as UTF-8.
            fwrite($output, "\u{FEFF}");
            fputcsv($output, ['No. order', 'Dibuat', 'Dibayar', 'Status', 'Nama', 'Email', 'Paket', 'Kupon', 'Subtotal', 'Diskon', 'Total', 'Metode bayar'], escape: '');

            $reports->orders($filters)->lazy(500)->each(function (Order $order) use ($output): void {
                fputcsv($output, [
                    $order->order_number,
                    $order->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                    $order->paid_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                    $order->status->label(),
                    $order->user?->name,
                    $order->user?->email,
                    $order->plan?->name,
                    $order->coupon?->code,
                    $order->subtotal,
                    $order->discount,
                    $order->total,
                    $order->getAttribute('provider'),
                ], escape: '');
            });

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Validated report filters; the range defaults to the current month so far.
     *
     * @return array{from: CarbonImmutable, to: CarbonImmutable, status: string|null, plan: int|null, search: string|null}
     */
    private function reportFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'plan' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')],
            'search' => ['nullable', 'string', 'max:100'],
        ], ['to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.'], ['from' => 'tanggal awal', 'to' => 'tanggal akhir', 'plan' => 'paket']);

        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to']) : CarbonImmutable::today();
        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from']) : $to->startOfMonth();

        if ($from->diffInDays($to) >= self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages(['from' => 'Rentang laporan maksimal '.self::MAX_RANGE_DAYS.' hari.']);
        }

        return [
            'from' => $from->startOfDay(),
            'to' => $to->endOfDay(),
            'status' => $validated['status'] ?? null,
            'plan' => isset($validated['plan']) ? (int) $validated['plan'] : null,
            'search' => filled($validated['search'] ?? null) ? trim($validated['search']) : null,
        ];
    }
}
