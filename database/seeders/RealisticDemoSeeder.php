<?php

namespace Database\Seeders;

use App\Enums\AffiliateStatus;
use App\Enums\AiFeature;
use App\Enums\AiTokenTransactionType;
use App\Enums\CommentReactionType;
use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\CouponType;
use App\Enums\MembershipStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;
use App\Models\AiMessageReport;
use App\Models\AiTopUpPackage;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\MembershipPlan;
use App\Models\RefundRequest;
use App\Models\SummaryTranslation;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Data that looks like a running business, for everything except books and summaries: readers,
 * plans, orders, payments, refunds, Libbi tokens, affiliates, reading activity, Libbi chats,
 * FAQs, testimonials, banners, and draft legal pages.
 *
 * Readers get @readora.id addresses from a fixed list (see people()), so purge() and
 * readora:check-production can always find them again. Running it again changes nothing once
 * the readers exist. It never runs in production.
 */
class RealisticDemoSeeder extends Seeder
{
    use RealisticDemoContent;

    private const int SEED = 20261202;

    private const int READER_COUNT = 150;

    private const string EMAIL_DOMAIN = 'readora.id';

    /**
     * The old generic demo readers ("Pembaca Contoh 1" and so on) this seeder replaces.
     */
    private const string GENERIC_DEMO_DOMAIN = '@contoh.readora.test';

    private Randomizer $random;

    private CarbonImmutable $now;

    private ?int $adminId = null;

    /**
     * The fixed list of demo readers, the same on every run.
     *
     * @return list<array{name: string, email: string}>
     */
    public static function people(): array
    {
        $random = new Randomizer(new Mt19937(self::SEED));
        $people = [];
        $used = [];

        while (count($people) < self::READER_COUNT) {
            $first = self::FIRST_NAMES[$random->getInt(0, count(self::FIRST_NAMES) - 1)];
            $last = self::LAST_NAMES[$random->getInt(0, count(self::LAST_NAMES) - 1)];
            $local = Str::lower("{$first}.{$last}");

            if (isset($used[$local])) {
                continue;
            }

            $used[$local] = true;
            $people[] = ['name' => "{$first} {$last}", 'email' => "{$local}@".self::EMAIL_DOMAIN];
        }

        return $people;
    }

    /**
     * Demo testimonial names, so the production check can tell they are still published.
     *
     * @return list<string>
     */
    public static function testimonialNames(): array
    {
        return array_column(self::TESTIMONIALS, 'name');
    }

    /**
     * Delete users with everything they own, including orders and affiliate records,
     * which the database keeps when an account is deleted.
     *
     * @param  Collection<int, int>  $userIds
     */
    public static function purge(Collection $userIds): void
    {
        if ($userIds->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($userIds): void {
            $orderIds = DB::table('orders')->whereIn('user_id', $userIds)->pluck('id');
            $affiliateIds = DB::table('affiliates')->whereIn('user_id', $userIds)->pluck('id');

            DB::table('refund_requests')->whereIn('order_id', $orderIds)->delete();
            DB::table('ai_token_transactions')->whereIn('user_id', $userIds)->delete();
            DB::table('memberships')->whereIn('order_id', $orderIds)->whereNotNull('parent_membership_id')->delete();
            DB::table('memberships')->whereIn('user_id', $userIds)->delete();
            DB::table('referral_conversions')->whereIn('affiliate_id', $affiliateIds)->orWhereIn('order_id', $orderIds)->delete();
            DB::table('withdrawal_requests')->whereIn('affiliate_id', $affiliateIds)->delete();
            DB::table('orders')->whereIn('affiliate_id', $affiliateIds)->update(['affiliate_id' => null]);
            DB::table('orders')->whereIn('id', $orderIds)->delete();
            DB::table('affiliates')->whereIn('id', $affiliateIds)->delete();
            User::query()->whereIn('id', $userIds)->delete();
        });
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('RealisticDemoSeeder must not run in production.');
        }

        $this->random = new Randomizer(new Mt19937(self::SEED + 1));
        $this->now = CarbonImmutable::now();
        $this->adminId = User::query()->where('role', UserRole::Admin)->orderBy('id')->value('id');

        self::purge(User::query()->where('email', 'like', '%'.self::GENERIC_DEMO_DOMAIN)->pluck('id'));

        $plans = $this->seedPlans();
        $this->seedMarketing();
        $this->seedLegalPages();

        if (User::query()->where('email', self::people()[0]['email'])->exists()) {
            return;
        }

        DB::transaction(function () use ($plans): void {
            $coupons = $this->seedCoupons();
            $packages = $this->seedTopUpPackages();
            $readers = $this->seedReaders();
            $affiliates = $this->seedAffiliates($readers);
            $this->seedOrders($readers, $plans, $coupons, $packages, $affiliates);
            $this->seedWithdrawals($affiliates);
            $this->seedReading($readers);
            $this->seedLibbi($readers);
            $this->seedSummaryReports($readers);
            $this->seedSearches();
        });
    }

    /**
     * Give the demo plans the names readers would see.
     *
     * @return array{monthly: MembershipPlan, yearly: MembershipPlan, family: MembershipPlan}
     */
    private function seedPlans(): array
    {
        $plans = [
            'monthly' => ['slug' => 'contoh-bulanan', 'name' => 'Bulanan', 'description' => 'Akses semua ringkasan teks dan audio selama 30 hari.', 'price' => 49000, 'compare_at_price' => null, 'seats' => 1, 'duration_days' => 30, 'sort_order' => 1],
            'yearly' => ['slug' => 'contoh-tahunan', 'name' => 'Tahunan', 'description' => 'Hemat lebih banyak dengan akses penuh selama setahun.', 'price' => 399000, 'compare_at_price' => 588000, 'seats' => 1, 'duration_days' => 365, 'sort_order' => 2],
            'family' => ['slug' => 'contoh-keluarga', 'name' => 'Keluarga', 'description' => 'Sekali bayar untuk 4 akun, progres masing-masing terpisah.', 'price' => 899000, 'compare_at_price' => 1196000, 'seats' => 4, 'duration_days' => null, 'sort_order' => 3],
        ];

        return array_map(function (array $plan): MembershipPlan {
            return MembershipPlan::query()->updateOrCreate(['slug' => $plan['slug']], [...$plan, 'is_active' => true]);
        }, $plans);
    }

    /**
     * @return array<string, Coupon>
     */
    private function seedCoupons(): array
    {
        $coupons = [
            'HEMAT20' => ['type' => CouponType::Percent, 'value' => 20, 'max_redemptions' => 500, 'starts_at' => $this->now->subMonths(3), 'expires_at' => $this->now->addMonths(2), 'is_active' => true],
            'BUKUBARU' => ['type' => CouponType::Fixed, 'value' => 25000, 'max_redemptions' => null, 'starts_at' => $this->now->subMonths(8), 'expires_at' => null, 'is_active' => true],
            'HARIBUKU' => ['type' => CouponType::Percent, 'value' => 30, 'max_redemptions' => 300, 'starts_at' => $this->now->subMonths(7)->startOfMonth(), 'expires_at' => $this->now->subMonths(7)->startOfMonth()->addDays(10), 'is_active' => false],
            'RAMADAN25' => ['type' => CouponType::Percent, 'value' => 25, 'max_redemptions' => 1000, 'starts_at' => $this->now->subMonths(9), 'expires_at' => $this->now->subMonths(8), 'is_active' => false],
        ];

        $saved = [];

        foreach ($coupons as $code => $coupon) {
            $saved[$code] = Coupon::query()->updateOrCreate(['code' => $code], $coupon);
        }

        return $saved;
    }

    /**
     * @return list<AiTopUpPackage>
     */
    private function seedTopUpPackages(): array
    {
        $packages = [
            ['slug' => 'token-50', 'name' => 'Token Ringan', 'description' => '50 pertanyaan tambahan untuk Libbi.', 'tokens' => 50, 'price' => 15000, 'compare_at_price' => null, 'sort_order' => 1],
            ['slug' => 'token-150', 'name' => 'Token Rutin', 'description' => '150 pertanyaan, cocok untuk yang sering berdiskusi dengan Libbi.', 'tokens' => 150, 'price' => 39000, 'compare_at_price' => 45000, 'sort_order' => 2],
            ['slug' => 'token-400', 'name' => 'Token Puas', 'description' => '400 pertanyaan untuk belajar intensif.', 'tokens' => 400, 'price' => 89000, 'compare_at_price' => 120000, 'sort_order' => 3],
        ];

        return array_map(fn (array $package): AiTopUpPackage => AiTopUpPackage::query()->updateOrCreate(['slug' => $package['slug']], [...$package, 'is_active' => true]), $packages);
    }

    /**
     * Readers who joined over the last year, with more joining in recent months.
     *
     * @return Collection<int, User>
     */
    private function seedReaders(): Collection
    {
        $password = Hash::make('password');
        $categoryIds = Category::query()->pluck('id')->all();

        return collect(self::people())->map(function (array $person, int $index) use ($password, $categoryIds): User {
            $joinedAt = $this->pastMoment(365, 0.55);
            $user = new User;
            $user->forceFill([
                'name' => $person['name'],
                'email' => $person['email'],
                'password' => $password,
                'email_verified_at' => $index % 23 === 7 ? null : $joinedAt->addMinutes($this->random->getInt(2, 90)),
                'deactivated_at' => $index % 41 === 13 ? $joinedAt->addDays($this->random->getInt(20, 60)) : null,
                'show_on_leaderboard' => $this->chance(0.4),
                'phone' => $this->chance(0.6) ? '+628'.$this->random->getInt(11, 59).$this->random->getInt(1000000, 9999999) : null,
                'community_rules_accepted_at' => $this->chance(0.5) ? $joinedAt->addDays(1) : null,
                'created_at' => $joinedAt,
                'updated_at' => $joinedAt,
            ])->save();

            if ($categoryIds !== []) {
                $picked = $this->pickMany($categoryIds, $this->random->getInt(1, 4));
                $user->interests()->attach(array_fill_keys($picked, ['created_at' => $joinedAt, 'updated_at' => $joinedAt]));
            }

            return $user;
        })->values();
    }

    /**
     * Readers who share a referral code. Most are active; one waits for approval and one is suspended.
     *
     * @param  Collection<int, User>  $readers
     * @return list<array{id: int, user_id: int, commission_percent: int, status: string, created_at: CarbonImmutable}>
     */
    private function seedAffiliates(Collection $readers): array
    {
        $statuses = [AffiliateStatus::Active, AffiliateStatus::Active, AffiliateStatus::Active, AffiliateStatus::Active, AffiliateStatus::Active, AffiliateStatus::Active, AffiliateStatus::Pending, AffiliateStatus::Suspended];
        $percents = [10, 10, 15, 10, 12, 10, 10, 10];
        $owners = $this->shuffled($readers->sortBy('created_at')->take(40))->take(count($statuses))->values();
        $affiliates = [];

        foreach ($owners as $index => $owner) {
            $createdAt = CarbonImmutable::parse($owner->created_at)->addDays($this->random->getInt(3, 30));
            $code = Str::limit(Str::upper(Str::before($owner->name, ' ')).(($index + 1) * 7), 20, '');
            $affiliate = [
                'user_id' => $owner->id,
                'commission_percent' => $percents[$index],
                'status' => $statuses[$index]->value,
                'created_at' => $createdAt,
            ];
            $id = DB::table('affiliates')->insertGetId([
                ...$affiliate,
                'code' => $code,
                'terms_accepted_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $affiliates[] = ['id' => $id, ...$affiliate];
        }

        return $affiliates;
    }

    /**
     * Twelve months of orders that grow over time, with payments, memberships, family invites,
     * coupons, referral commissions, Libbi token purchases, and a few refunds.
     *
     * @param  Collection<int, User>  $readers
     * @param  array{monthly: MembershipPlan, yearly: MembershipPlan, family: MembershipPlan}  $plans
     * @param  array<string, Coupon>  $coupons
     * @param  list<AiTopUpPackage>  $packages
     * @param  list<array{id: int, user_id: int, commission_percent: int, status: string, created_at: CarbonImmutable}>  $affiliates
     */
    private function seedOrders(Collection $readers, array $plans, array $coupons, array $packages, array $affiliates): void
    {
        $moments = [];

        for ($monthsAgo = 11; $monthsAgo >= 0; $monthsAgo--) {
            $count = 8 + (11 - $monthsAgo) * 3 + $this->random->getInt(0, 5);
            $monthStart = $this->now->subMonths($monthsAgo)->startOfMonth();
            $monthEnd = $monthsAgo === 0 ? $this->now : $monthStart->endOfMonth();

            for ($i = 0; $i < $count; $i++) {
                $moments[] = $monthStart->addSeconds($this->random->getInt(0, max(1, $monthEnd->getTimestamp() - $monthStart->getTimestamp())));
            }
        }

        usort($moments, fn (CarbonImmutable $a, CarbonImmutable $b): int => $a <=> $b);

        $activeAffiliates = array_values(array_filter($affiliates, fn (array $affiliate): bool => $affiliate['status'] === AffiliateStatus::Active->value));
        $tokenBalances = [];
        $paidPlanOrders = [];
        $redeemed = [];

        foreach ($moments as $orderedAt) {
            $buyer = $readers->filter(fn (User $reader): bool => CarbonImmutable::parse($reader->created_at)->lt($orderedAt))->values();

            if ($buyer->isEmpty()) {
                continue;
            }

            $user = $buyer[$this->random->getInt(0, $buyer->count() - 1)];
            $plan = null;
            $package = null;

            if ($this->chance(0.18)) {
                $package = $packages[$this->random->getInt(0, count($packages) - 1)];
                $subtotal = $package->price;
            } else {
                $plan = $this->weightedPlan($plans);
                $subtotal = $plan->price;
            }

            $status = $this->orderStatus($orderedAt);
            $coupon = null;
            $discount = 0;

            if ($plan !== null && $this->chance(0.16)) {
                $coupon = $this->couponFor($coupons, $orderedAt);

                if ($coupon !== null) {
                    $discount = $coupon->type === CouponType::Percent ? intdiv($subtotal * $coupon->value, 100) : min($subtotal, $coupon->value);
                }
            }

            $affiliate = null;

            if ($plan !== null && $this->chance(0.12)) {
                $candidates = array_values(array_filter($activeAffiliates, fn (array $affiliate): bool => $affiliate['user_id'] !== $user->id && $affiliate['created_at']->lt($orderedAt)));
                $affiliate = $candidates === [] ? null : $candidates[$this->random->getInt(0, count($candidates) - 1)];
            }

            $total = $subtotal - $discount;
            $paidAt = $status === OrderStatus::Paid ? $orderedAt->addMinutes($this->random->getInt(1, 40)) : null;
            $orderId = DB::table('orders')->insertGetId([
                'order_number' => 'RDR'.$orderedAt->format('ymd').Str::upper($this->random->getBytesFromString('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 12)),
                'user_id' => $user->id,
                'membership_plan_id' => $plan?->id,
                'ai_top_up_package_id' => $package?->id,
                'ai_tokens' => $package?->tokens,
                'coupon_id' => $coupon?->id,
                'affiliate_id' => $affiliate['id'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'currency' => 'IDR',
                'status' => $status->value,
                'paid_at' => $paidAt,
                'expires_at' => $orderedAt->addHours(24),
                'created_at' => $orderedAt,
                'updated_at' => $paidAt ?? $orderedAt,
            ]);

            $this->createPayment($orderId, $total, $status, $orderedAt, $paidAt);

            if ($status !== OrderStatus::Paid) {
                continue;
            }

            if ($coupon !== null) {
                $coupon->increment('redeemed_count');
            }

            if ($package !== null) {
                $tokenBalances[$user->id] = ($tokenBalances[$user->id] ?? 0) + $package->tokens;
                $this->tokenTransaction($user->id, $orderId, AiTokenTransactionType::Purchase, null, $package->tokens, $tokenBalances[$user->id], "purchase:{$orderId}", $paidAt);
                $tokenBalances[$user->id] = $this->spendTokens($user->id, $tokenBalances[$user->id], $paidAt);

                continue;
            }

            $membershipId = DB::table('memberships')->insertGetId([
                'user_id' => $user->id,
                'membership_plan_id' => $plan->id,
                'order_id' => $orderId,
                'status' => MembershipStatus::Active->value,
                'starts_at' => $paidAt,
                'ends_at' => $plan->duration_days === null ? null : $paidAt->addDays($plan->duration_days),
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);

            if ($plan->seats > 1) {
                $redeemed = $this->seedFamilyInvites($membershipId, $plan, $user, $readers, $paidAt, $redeemed);
            }

            if ($affiliate !== null) {
                DB::table('referral_conversions')->insert([
                    'affiliate_id' => $affiliate['id'],
                    'order_id' => $orderId,
                    'order_total' => $total,
                    'commission' => intdiv($total * $affiliate['commission_percent'], 100),
                    'status' => 'earned',
                    'available_at' => $paidAt->addDays(RefundRequest::WINDOW_DAYS),
                    'created_at' => $paidAt,
                    'updated_at' => $paidAt,
                ]);
            }

            $paidPlanOrders[] = ['id' => $orderId, 'user_id' => $user->id, 'membership_id' => $membershipId, 'paid_at' => $paidAt];
        }

        foreach ($tokenBalances as $userId => $balance) {
            DB::table('ai_token_balances')->insert(['user_id' => $userId, 'balance' => $balance, 'updated_at' => $this->now]);
        }

        $this->seedRefunds($paidPlanOrders);
    }

    private function createPayment(int $orderId, int $amount, OrderStatus $status, CarbonImmutable $orderedAt, ?CarbonImmutable $paidAt): void
    {
        $paymentStatus = match ($status) {
            OrderStatus::Paid, OrderStatus::Refunded => PaymentStatus::Paid,
            OrderStatus::Expired => PaymentStatus::Expired,
            OrderStatus::Failed => PaymentStatus::Failed,
            OrderStatus::Pending => PaymentStatus::Pending,
        };
        $reference = 'SP'.$orderedAt->format('YmdHis').$this->random->getInt(1000, 9999);

        DB::table('payments')->insert([
            'order_id' => $orderId,
            'provider' => 'singapay',
            'provider_reference' => $reference,
            'provider_transaction_id' => $paidAt ? 'TRX'.$this->random->getInt(100000000, 999999999) : null,
            'payment_url' => null,
            'amount' => $amount,
            'status' => $paymentStatus->value,
            'paid_at' => $paidAt,
            'expires_at' => $orderedAt->addHours(24),
            'created_at' => $orderedAt,
            'updated_at' => $paidAt ?? $orderedAt,
        ]);
    }

    /**
     * Libbi questions paid with tokens after a purchase. Returns the balance left.
     */
    private function spendTokens(int $userId, int $balance, CarbonImmutable $from): int
    {
        $cost = AiFeature::AssistantMessage->defaultTokenCost();
        $uses = min($balance, $this->random->getInt(0, 12));

        for ($i = 0; $i < $uses; $i++) {
            $usedAt = $from->addHours($this->random->getInt(2, 24 * 20));

            if ($usedAt->gt($this->now)) {
                break;
            }

            $balance -= $cost;
            $this->tokenTransaction($userId, null, AiTokenTransactionType::Usage, AiFeature::AssistantMessage, -$cost, $balance, null, $usedAt);
        }

        return $balance;
    }

    private function tokenTransaction(int $userId, ?int $orderId, AiTokenTransactionType $type, ?AiFeature $feature, int $amount, int $balanceAfter, ?string $key, CarbonImmutable $at): void
    {
        DB::table('ai_token_transactions')->insert([
            'user_id' => $userId,
            'order_id' => $orderId,
            'type' => $type->value,
            'feature' => $feature?->value,
            'amount' => $amount,
            'balance_after' => $balanceAfter,
            'idempotency_key' => $key,
            'created_at' => $at,
        ]);
    }

    /**
     * Invite codes for a family plan; some were already used by other readers.
     *
     * @param  Collection<int, User>  $readers
     * @param  array<int, true>  $redeemed
     * @return array<int, true>
     */
    private function seedFamilyInvites(int $membershipId, MembershipPlan $plan, User $owner, Collection $readers, CarbonImmutable $paidAt, array $redeemed): array
    {
        for ($seat = 1; $seat < $plan->seats; $seat++) {
            $member = null;

            if ($this->chance(0.65)) {
                $member = $readers->first(fn (User $reader): bool => $reader->id !== $owner->id && ! isset($redeemed[$reader->id]) && CarbonImmutable::parse($reader->created_at)->lt($paidAt) && $this->chance(0.08));
            }

            $redeemedAt = $member ? $paidAt->addDays($this->random->getInt(0, 6)) : null;
            DB::table('membership_invites')->insert([
                'membership_id' => $membershipId,
                'code' => Str::upper($this->random->getBytesFromString('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 8)),
                'redeemed_by' => $member?->id,
                'redeemed_at' => $redeemedAt,
                'created_at' => $paidAt,
                'updated_at' => $redeemedAt ?? $paidAt,
            ]);

            if ($member !== null && $redeemedAt->lte($this->now)) {
                $redeemed[$member->id] = true;
                DB::table('memberships')->insert([
                    'user_id' => $member->id,
                    'membership_plan_id' => $plan->id,
                    'parent_membership_id' => $membershipId,
                    'note' => 'Anggota paket keluarga',
                    'status' => MembershipStatus::Active->value,
                    'starts_at' => $redeemedAt,
                    'ends_at' => null,
                    'created_at' => $redeemedAt,
                    'updated_at' => $redeemedAt,
                ]);
            }
        }

        return $redeemed;
    }

    /**
     * Two refunds waiting for a decision, one approved, and one rejected.
     *
     * @param  list<array{id: int, user_id: int, membership_id: int, paid_at: CarbonImmutable}>  $orders
     */
    private function seedRefunds(array $orders): void
    {
        $recent = array_values(array_filter($orders, fn (array $order): bool => $order['paid_at']->gt($this->now->subDays(RefundRequest::WINDOW_DAYS - 1))));
        $older = array_values(array_filter($orders, fn (array $order): bool => $order['paid_at']->lt($this->now->subDays(30))));
        $reasons = [
            'Saya tidak sengaja membeli paket bulanan, seharusnya tahunan.',
            'Aplikasi sering keluar sendiri di HP saya, jadi belum bisa dipakai.',
            'Terdobel bayar karena koneksi putus saat pembayaran.',
            'Ternyata buku yang saya cari belum tersedia dalam bahasa Melayu.',
        ];

        foreach (array_slice($recent, 0, 2) as $index => $order) {
            $this->createRefund($order, $reasons[$index], RefundStatus::Pending, null);
        }

        if (isset($older[3])) {
            $this->createRefund($older[3], $reasons[2], RefundStatus::Approved, 'Pembayaran ganda terverifikasi, dana dikembalikan.');
        }

        if (isset($older[8])) {
            $this->createRefund($older[8], $reasons[3], RefundStatus::Rejected, 'Pengajuan melewati batas 7 hari setelah pembayaran.');
        }
    }

    /**
     * @param  array{id: int, user_id: int, membership_id: int, paid_at: CarbonImmutable}  $order
     */
    private function createRefund(array $order, string $reason, RefundStatus $status, ?string $note): void
    {
        $requestedAt = $order['paid_at']->addDays($this->random->getInt(1, 5));
        $processedAt = $status === RefundStatus::Pending ? null : $requestedAt->addDays($this->random->getInt(1, 2));

        DB::table('refund_requests')->insert([
            'order_id' => $order['id'],
            'user_id' => $order['user_id'],
            'reason' => $reason,
            'status' => $status->value,
            'admin_note' => $note,
            'processed_by' => $processedAt ? $this->adminId : null,
            'processed_at' => $processedAt,
            'created_at' => $requestedAt,
            'updated_at' => $processedAt ?? $requestedAt,
        ]);

        if ($status === RefundStatus::Approved) {
            DB::table('orders')->where('id', $order['id'])->update(['status' => OrderStatus::Refunded->value]);
            DB::table('memberships')->where('id', $order['membership_id'])->update(['status' => MembershipStatus::Revoked->value, 'revoked_at' => $processedAt]);
            DB::table('referral_conversions')->where('order_id', $order['id'])->update(['status' => 'reversed']);
        }
    }

    /**
     * Paid out, pending, and rejected withdrawals, never more than an affiliate earned.
     *
     * @param  list<array{id: int, user_id: int, commission_percent: int, status: string, created_at: CarbonImmutable}>  $affiliates
     */
    private function seedWithdrawals(array $affiliates): void
    {
        $banks = ['BCA', 'BRI', 'Mandiri', 'BNI', 'Bank Jago', 'CIMB Niaga'];
        $users = User::query()->whereIn('id', array_column($affiliates, 'user_id'))->pluck('name', 'id');
        $active = array_values(array_filter($affiliates, fn (array $affiliate): bool => $affiliate['status'] === AffiliateStatus::Active->value));

        foreach ($active as $index => $affiliate) {
            $earned = (int) DB::table('referral_conversions')
                ->where('affiliate_id', $affiliate['id'])
                ->where('status', 'earned')
                ->where('available_at', '<=', $this->now)
                ->sum('commission');

            if ($earned < 30000) {
                continue;
            }

            $status = match ($index % 4) {
                1 => WithdrawalStatus::Pending,
                3 => WithdrawalStatus::Rejected,
                default => WithdrawalStatus::Paid,
            };
            $requestedAt = $this->now->subDays($this->random->getInt(2, 40));
            $processedAt = $status === WithdrawalStatus::Pending ? null : $requestedAt->addDays(1);
            $withdrawal = new WithdrawalRequest;
            $withdrawal->forceFill([
                'affiliate_id' => $affiliate['id'],
                'amount' => (int) (floor($earned * 0.8 / 5000) * 5000),
                'bank_name' => $banks[$index % count($banks)],
                'account_number' => (string) $this->random->getInt(1000000000, 9999999999),
                'account_holder' => (string) $users[$affiliate['user_id']],
                'status' => $status->value,
                'admin_note' => $status === WithdrawalStatus::Rejected ? 'Nama pemilik rekening tidak sesuai dengan nama akun.' : null,
                'processed_by' => $processedAt ? $this->adminId : null,
                'processed_at' => $processedAt,
                'created_at' => $requestedAt,
                'updated_at' => $processedAt ?? $requestedAt,
            ])->save();
        }
    }

    /**
     * Likes, saved books, comments with reactions and reports, notes, flashcards, playlists,
     * reading plans, and streaks, on books that have a cover.
     *
     * @param  Collection<int, User>  $readers
     */
    private function seedReading(Collection $readers): void
    {
        $bookIds = Book::query()->whereNotNull('cover_image_path')->orderByDesc('is_featured')->orderByDesc('is_popular')->orderBy('id')->limit(80)->pluck('id')->all();

        if ($bookIds === []) {
            return;
        }

        $active = $readers->whereNull('deactivated_at')->values();
        $commentIds = [];

        foreach ($active as $index => $reader) {
            $joinedAt = CarbonImmutable::parse($reader->created_at);

            foreach ($this->pickMany($bookIds, $this->random->getInt(0, 8)) as $bookId) {
                $at = $this->between($joinedAt, $this->now);
                DB::table('book_likes')->insert(['user_id' => $reader->id, 'book_id' => $bookId, 'created_at' => $at, 'updated_at' => $at]);
            }

            foreach ($this->pickMany($bookIds, $this->random->getInt(0, 6)) as $bookId) {
                $at = $this->between($joinedAt, $this->now);
                DB::table('saved_books')->insert(['user_id' => $reader->id, 'book_id' => $bookId, 'created_at' => $at, 'updated_at' => $at]);
            }

            if ($this->chance(0.35)) {
                $at = $this->between($joinedAt, $this->now);
                $commentIds[] = DB::table('book_comments')->insertGetId([
                    'user_id' => $reader->id,
                    'book_id' => $bookIds[$this->random->getInt(0, min(29, count($bookIds) - 1))],
                    'body' => self::COMMENTS[$this->random->getInt(0, count(self::COMMENTS) - 1)],
                    'is_hidden' => false,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }

            if ($this->chance(0.25)) {
                $at = $this->between($joinedAt, $this->now);
                DB::table('notes')->insert([
                    'user_id' => $reader->id,
                    'book_id' => $bookIds[$this->random->getInt(0, count($bookIds) - 1)],
                    'body' => self::NOTES[$this->random->getInt(0, count(self::NOTES) - 1)],
                    'source' => 'reader',
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }

            if ($this->chance(0.3)) {
                foreach ($this->pickMany(array_keys(self::FLASHCARDS), $this->random->getInt(1, 4)) as $cardIndex) {
                    $at = $this->between($joinedAt, $this->now);
                    $repetitions = $this->random->getInt(0, 5);
                    DB::table('flashcards')->insert([
                        'user_id' => $reader->id,
                        'front' => self::FLASHCARDS[$cardIndex]['front'],
                        'back' => self::FLASHCARDS[$cardIndex]['back'],
                        'interval_days' => [0, 1, 3, 7, 16, 35][$repetitions],
                        'ease_percent' => 250,
                        'repetitions' => $repetitions,
                        'next_review_at' => $this->now->addDays($this->random->getInt(-2, 14)),
                        'created_at' => $at,
                        'updated_at' => $at,
                    ]);
                }
            }

            if ($index % 7 === 0) {
                $at = $this->between($joinedAt, $this->now);
                $playlistId = DB::table('playlists')->insertGetId(['user_id' => $reader->id, 'name' => self::PLAYLIST_NAMES[$index % count(self::PLAYLIST_NAMES)], 'created_at' => $at, 'updated_at' => $at]);

                foreach ($this->pickMany($bookIds, $this->random->getInt(3, 6)) as $position => $bookId) {
                    DB::table('playlist_items')->insert(['playlist_id' => $playlistId, 'book_id' => $bookId, 'position' => $position, 'created_at' => $at, 'updated_at' => $at]);
                }
            }

            if ($index % 9 === 0) {
                $plan = self::READING_PLANS[$index % count(self::READING_PLANS)];
                $at = $this->between($joinedAt, $this->now);
                $planId = DB::table('reading_plans')->insertGetId([
                    'user_id' => $reader->id,
                    'title' => $plan['title'],
                    'goal' => $plan['goal'],
                    'target_date' => $at->addMonths(3)->toDateString(),
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);

                foreach ($this->pickMany($bookIds, 4) as $position => $bookId) {
                    DB::table('reading_plan_items')->insert([
                        'reading_plan_id' => $planId,
                        'book_id' => $bookId,
                        'position' => $position,
                        'completed_at' => $position < 2 ? $this->between($at, $this->now) : null,
                        'created_at' => $at,
                        'updated_at' => $at,
                    ]);
                }
            }

            if ($this->chance(0.55)) {
                $current = $this->chance(0.6) ? $this->random->getInt(1, 21) : 0;
                DB::table('reading_streaks')->insert([
                    'user_id' => $reader->id,
                    'current_days' => $current,
                    'longest_days' => $current + $this->random->getInt(0, 30),
                    'last_activity_on' => $this->now->subDays($current > 0 ? $this->random->getInt(0, 1) : $this->random->getInt(3, 30))->toDateString(),
                    'created_at' => $joinedAt,
                    'updated_at' => $this->now,
                ]);
            }
        }

        $this->seedCommentReactions($commentIds, $active);
    }

    /**
     * @param  list<int>  $commentIds
     * @param  Collection<int, User>  $readers
     */
    private function seedCommentReactions(array $commentIds, Collection $readers): void
    {
        $types = CommentReactionType::cases();
        $reportReasons = ['Spam atau promosi', 'Bahasa kasar', 'Membocorkan isi buku tanpa peringatan'];

        foreach ($commentIds as $index => $commentId) {
            $reactors = $this->shuffled($readers)->take($this->random->getInt(0, 9));

            foreach ($reactors as $reactor) {
                DB::table('comment_reactions')->insert([
                    'book_comment_id' => $commentId,
                    'user_id' => $reactor->id,
                    'type' => $types[$this->random->getInt(0, count($types) - 1)]->value,
                    'created_at' => $this->now->subDays($this->random->getInt(0, 30)),
                    'updated_at' => $this->now,
                ]);
            }

            if ($index % 17 === 5) {
                DB::table('comment_reports')->insert([
                    'book_comment_id' => $commentId,
                    'user_id' => $readers[$this->random->getInt(0, $readers->count() - 1)]->id,
                    'reason' => $reportReasons[$index % count($reportReasons)],
                    'created_at' => $this->now->subDays($this->random->getInt(0, 5)),
                    'updated_at' => $this->now,
                ]);
            }
        }

        if (isset($commentIds[3])) {
            DB::table('book_comments')->where('id', $commentIds[3])->update(['is_hidden' => true]);
        }
    }

    /**
     * Conversations with Libbi about books, daily usage, and a few reported answers.
     *
     * @param  Collection<int, User>  $readers
     */
    private function seedLibbi(Collection $readers): void
    {
        $books = Book::query()->whereNotNull('cover_image_path')->orderByDesc('is_popular')->orderBy('id')->limit(30)->get(['id', 'title']);

        if ($books->isEmpty()) {
            return;
        }

        $talkers = $this->shuffled($readers->whereNull('deactivated_at'))->take(45)->values();
        $assistantMessageIds = [];

        foreach ($talkers as $index => $reader) {
            $book = $books[$index % $books->count()];
            $startedAt = $this->between(CarbonImmutable::parse($reader->created_at), $this->now);
            $exchanges = $this->pickMany(array_keys(self::LIBBI_EXCHANGES), $this->random->getInt(1, 3));
            $conversationId = DB::table('ai_conversations')->insertGetId([
                'user_id' => $reader->id,
                'book_id' => $book->id,
                'title' => Str::limit(self::LIBBI_EXCHANGES[$exchanges[0]]['question'], 110, ''),
                'created_at' => $startedAt,
                'updated_at' => $startedAt,
            ]);
            $at = $startedAt;

            foreach ($exchanges as $exchange) {
                $question = self::LIBBI_EXCHANGES[$exchange]['question'];
                $answer = str_replace(':title:', $book->title, self::LIBBI_EXCHANGES[$exchange]['answer']);

                DB::table('ai_messages')->insert(['ai_conversation_id' => $conversationId, 'role' => 'user', 'content' => $question, 'mode' => 'ask', 'created_at' => $at, 'updated_at' => $at]);
                $at = $at->addSeconds($this->random->getInt(4, 15));
                $assistantMessageIds[] = DB::table('ai_messages')->insertGetId([
                    'ai_conversation_id' => $conversationId,
                    'role' => 'assistant',
                    'content' => $answer,
                    'mode' => 'ask',
                    'input_tokens' => $this->random->getInt(900, 2600),
                    'output_tokens' => $this->random->getInt(120, 420),
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
                $at = $at->addMinutes($this->random->getInt(1, 20));
            }

            DB::table('ai_conversations')->where('id', $conversationId)->update(['updated_at' => $at]);
        }

        foreach ($talkers->take(30) as $reader) {
            foreach ($this->pickMany(range(0, 13), $this->random->getInt(2, 9)) as $daysAgo) {
                DB::table('ai_daily_usages')->insert([
                    'user_id' => $reader->id,
                    'usage_date' => $this->now->subDays($daysAgo)->toDateString(),
                    'messages_count' => $this->random->getInt(1, 18),
                ]);
            }
        }

        foreach ([3, 11, 24] as $position => $messageIndex) {
            if (! isset($assistantMessageIds[$messageIndex])) {
                continue;
            }

            $conversationUser = DB::table('ai_messages')
                ->join('ai_conversations', 'ai_conversations.id', '=', 'ai_messages.ai_conversation_id')
                ->where('ai_messages.id', $assistantMessageIds[$messageIndex])
                ->value('ai_conversations.user_id');
            $reason = AiMessageReport::REASONS[$position % count(AiMessageReport::REASONS)];

            DB::table('ai_message_reports')->insert([
                'ai_message_id' => $assistantMessageIds[$messageIndex],
                'user_id' => $conversationUser,
                'reason' => $reason,
                'note' => ['Jawaban menyebut bab yang tidak ada di ringkasan.', null, 'Terlalu umum, kurang spesifik ke buku ini.'][$position],
                'created_at' => $this->now->subDays($position + 1),
                'updated_at' => $this->now->subDays($position + 1),
            ]);
        }
    }

    /**
     * Readers reporting problems in the summaries that exist. The summaries themselves stay as they are.
     *
     * @param  Collection<int, User>  $readers
     */
    private function seedSummaryReports(Collection $readers): void
    {
        $translations = SummaryTranslation::query()->with('chapters:id,summary_translation_id')->limit(5)->get();

        if ($translations->isEmpty()) {
            return;
        }

        $reports = [
            [SummaryReportCategory::Typo, 'Ada salah ketik di paragraf kedua: "kebiasan" seharusnya "kebiasaan".', SummaryReportStatus::Resolved],
            [SummaryReportCategory::Audio, 'Audio bab 3 terpotong di menit terakhir.', SummaryReportStatus::Open],
            [SummaryReportCategory::Translation, 'Terjemahan istilah "mindset" kurang pas di versi Melayu.', SummaryReportStatus::Open],
            [SummaryReportCategory::Incomplete, 'Bab terakhir terasa terlalu singkat dibanding bab lain.', SummaryReportStatus::Dismissed],
        ];

        foreach ($reports as $index => [$category, $message, $status]) {
            $translation = $translations[$index % $translations->count()];
            $reportedAt = $this->now->subDays($this->random->getInt(1, 20));
            $resolvedAt = $status === SummaryReportStatus::Open ? null : $reportedAt->addDays(1);

            DB::table('summary_reports')->insert([
                'summary_translation_id' => $translation->id,
                'summary_chapter_id' => $translation->chapters->first()?->id,
                'user_id' => $readers[$this->random->getInt(0, $readers->count() - 1)]->id,
                'category' => $category->value,
                'message' => $message,
                'status' => $status->value,
                'admin_note' => $status === SummaryReportStatus::Resolved ? 'Sudah diperbaiki, terima kasih.' : null,
                'resolved_by' => $resolvedAt ? $this->adminId : null,
                'resolved_at' => $resolvedAt,
                'created_at' => $reportedAt,
                'updated_at' => $resolvedAt ?? $reportedAt,
            ]);
        }
    }

    /**
     * Two months of catalog searches, mostly in Indonesian, a few with no result.
     */
    private function seedSearches(): void
    {
        $rows = [];

        for ($i = 0; $i < 320; $i++) {
            $term = self::SEARCH_TERMS[(int) floor(count(self::SEARCH_TERMS) * ($this->random->getFloat(0, 1) ** 1.6))];
            $rows[] = [
                'term' => $term,
                'locale' => $this->chance(0.82) ? 'id' : ($this->chance(0.6) ? 'en' : 'ms'),
                'results_count' => in_array($term, ['atomik', 'keuanga'], true) ? 0 : $this->random->getInt(1, 48),
                'created_at' => $this->pastMoment(60, 0.8),
            ];
        }

        DB::table('search_logs')->insert($rows);
    }

    /**
     * FAQs, testimonials, banners, and announcements, replacing the "contoh" placeholders.
     */
    private function seedMarketing(): void
    {
        Faq::query()->whereJsonContains('question->id', 'Pertanyaan contoh?')->delete();

        foreach (self::FAQS as $index => $faq) {
            $existing = Faq::query()->get()->first(fn (Faq $saved): bool => ($saved->question['id'] ?? null) === $faq['question']['id']);
            ($existing ?? new Faq)->fill([...$faq, 'is_active' => true, 'sort_order' => $index + 1])->save();
        }

        Testimonial::query()->where('name', 'Pembaca Contoh')->delete();

        foreach (self::TESTIMONIALS as $index => $testimonial) {
            Testimonial::query()->updateOrCreate(['name' => $testimonial['name']], [...$testimonial, 'is_active' => true, 'sort_order' => $index + 1]);
        }

        $banners = [
            'home_top' => ['title' => ['id' => 'Hemat 20% paket Tahunan', 'en' => 'Save 20% on the Yearly plan', 'ms' => 'Jimat 20% pelan Tahunan'], 'body' => ['id' => 'Pakai kode HEMAT20 sampai akhir bulan depan.', 'en' => 'Use code HEMAT20 until the end of next month.', 'ms' => 'Gunakan kod HEMAT20 sehingga hujung bulan depan.'], 'link_url' => 'https://readora.id/#harga'],
            'home_middle' => ['title' => ['id' => 'Koleksi keuangan pribadi', 'en' => 'Personal finance collection', 'ms' => 'Koleksi kewangan peribadi'], 'body' => ['id' => 'Mulai rapikan keuangan dengan ringkasan pilihan editor.', 'en' => 'Get your money in order with our editors\' picks.', 'ms' => 'Urus kewangan dengan pilihan editor kami.'], 'link_url' => 'https://readora.id/blog/tujuh-buku-keuangan-pribadi-untuk-pemula'],
            'popup' => ['title' => ['id' => 'Tanya Libbi tentang bukumu', 'en' => 'Ask Libbi about your book', 'ms' => 'Tanya Libbi tentang buku anda'], 'body' => ['id' => 'Asisten AI yang menjawab dari isi buku, lengkap dengan bab sumbernya.', 'en' => 'An AI assistant that answers from the book and cites the chapter.', 'ms' => 'Pembantu AI yang menjawab berdasarkan isi buku.'], 'link_url' => 'https://readora.id/blog/lima-pertanyaan-yang-paling-berguna-untuk-libbi'],
        ];

        foreach ($banners as $placement => $banner) {
            $saved = Banner::query()->where('placement', $placement)->where('link_url', 'like', 'https://readora.test/contoh/%')->first()
                ?? Banner::query()->firstOrNew(['placement' => $placement, 'link_url' => $banner['link_url']]);
            $saved->fill([...$banner, 'placement' => $placement, 'is_active' => true, 'sort_order' => 1])->save();
        }

        Announcement::query()->where('link_url', 'https://readora.test/contoh/pengumuman')->delete();
        $announcements = [
            ['days_ago' => 2, 'title' => ['id' => 'Ringkasan baru setiap Senin', 'en' => 'New summaries every Monday', 'ms' => 'Ringkasan baharu setiap Isnin'], 'body' => ['id' => 'Minggu ini ada 6 ringkasan baru di kategori Karier dan Bisnis.', 'en' => 'Six new summaries in Career & Business this week.', 'ms' => 'Enam ringkasan baharu dalam Kerjaya & Perniagaan minggu ini.'], 'link_url' => null],
            ['days_ago' => 12, 'title' => ['id' => 'Libbi kini bisa membuat kuis', 'en' => 'Libbi can now make quizzes', 'ms' => 'Libbi kini boleh membuat kuiz'], 'body' => ['id' => 'Uji pemahamanmu dengan kuis singkat dari setiap bab.', 'en' => 'Test yourself with short quizzes for each chapter.', 'ms' => 'Uji kefahaman anda dengan kuiz ringkas setiap bab.'], 'link_url' => null],
            ['days_ago' => 30, 'title' => ['id' => 'Readora hadir dalam 3 bahasa', 'en' => 'Readora now speaks 3 languages', 'ms' => 'Readora kini dalam 3 bahasa'], 'body' => ['id' => 'Ringkasan, audio, dan Libbi kini tersedia dalam Indonesia, English, dan Melayu.', 'en' => 'Summaries, audio, and Libbi are now in Indonesian, English, and Malay.', 'ms' => 'Ringkasan, audio dan Libbi kini dalam bahasa Indonesia, Inggeris dan Melayu.'], 'link_url' => 'https://readora.id/blog/readora-kini-hadir-dalam-tiga-bahasa'],
        ];

        foreach ($announcements as $announcement) {
            $publishedAt = $this->now->subDays($announcement['days_ago']);
            $saved = Announcement::query()->get()->first(fn (Announcement $item): bool => ($item->title['id'] ?? null) === $announcement['title']['id']) ?? new Announcement;
            $saved->forceFill([
                'title' => $announcement['title'],
                'body' => $announcement['body'],
                'link_url' => $announcement['link_url'],
                'created_by' => $this->adminId,
                'published_at' => $publishedAt,
                'created_at' => $saved->exists ? $saved->created_at : $publishedAt,
            ])->save();
        }
    }

    /**
     * Draft legal pages in Indonesian, replacing the "Teks contoh" placeholders. An admin's own text is kept.
     */
    private function seedLegalPages(): void
    {
        foreach ($this->legalPages() as $slug => $page) {
            $contentPage = ContentPage::query()->firstOrCreate(['type' => ContentPageType::Page, 'slug' => $slug], ['is_published' => true, 'published_at' => $this->now]);
            $placeholders = $contentPage->translations()->where('body', 'like', '%Teks contoh untuk pengembangan%');

            if ($contentPage->translations()->exists() && ! (clone $placeholders)->exists()) {
                continue;
            }

            $indonesian = $contentPage->translations()->where('locale', ContentLocale::Indonesian)->first();
            (clone $placeholders)->where('locale', '!=', ContentLocale::Indonesian->value)->delete();

            if ($indonesian === null || str_contains($indonesian->body, 'Teks contoh untuk pengembangan')) {
                $contentPage->translations()->updateOrCreate(['locale' => ContentLocale::Indonesian], ['title' => $page['title'], 'excerpt' => $page['excerpt'], 'body' => $page['body']]);
            }
            $contentPage->update(['is_published' => true, 'published_at' => $contentPage->published_at ?? $this->now]);
        }
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private function legalPages(): array
    {
        return [
            'privacy' => [
                'title' => 'Kebijakan Privasi',
                'excerpt' => 'Data apa yang kami kumpulkan, untuk apa, dan bagaimana kamu bisa mengaturnya.',
                'body' => '<p>Kebijakan ini menjelaskan bagaimana Readora mengumpulkan, memakai, dan melindungi data pribadimu saat memakai aplikasi dan situs readora.id.</p><h2>Data yang kami kumpulkan</h2><ul><li>Data akun: nama, alamat email, nomor telepon jika kamu mengisinya, dan foto profil.</li><li>Data penggunaan: buku yang dibaca, progres, sorotan, catatan, flashcard, dan riwayat percakapan dengan Libbi.</li><li>Data transaksi: paket yang dibeli, nominal, dan status pembayaran. Data kartu atau rekening tidak kami simpan; pembayaran diproses oleh SingaPay.</li><li>Data perangkat: jenis perangkat, versi aplikasi, dan token notifikasi.</li></ul><h2>Untuk apa data dipakai</h2><ul><li>Menyediakan layanan, termasuk menyimpan progres dan menyinkronkannya antarperangkat.</li><li>Memberi rekomendasi buku sesuai minat.</li><li>Memproses pembayaran, refund, dan komisi afiliasi.</li><li>Menjawab pertanyaan ke Libbi. Pertanyaanmu dikirim ke penyedia model AI hanya untuk membuat jawaban.</li></ul><h2>Berbagi data</h2><p>Kami tidak menjual data pribadi. Data hanya dibagikan ke penyedia layanan yang membantu kami menjalankan Readora, seperti penyedia pembayaran, hosting, dan model AI, sebatas yang diperlukan.</p><h2>Hak kamu</h2><p>Kamu dapat melihat, mengubah, mengunduh, atau menghapus akun beserta datanya melalui menu Profil di aplikasi, atau dengan menghubungi kami.</p><h2>Hubungi kami</h2><p>Pertanyaan tentang privasi dapat dikirim ke tim Readora melalui menu Bantuan di aplikasi.</p>',
            ],
            'terms' => [
                'title' => 'Syarat Layanan',
                'excerpt' => 'Ketentuan memakai Readora, termasuk akun, paket member, dan konten.',
                'body' => '<p>Dengan membuat akun atau memakai Readora, kamu menyetujui syarat berikut.</p><h2>Akun</h2><ul><li>Kamu bertanggung jawab menjaga kerahasiaan kata sandi.</li><li>Satu akun untuk satu orang. Paket Keluarga memakai undangan agar setiap anggota punya akun sendiri.</li></ul><h2>Paket member</h2><ul><li>Paket berlaku sesuai durasi yang tertera saat pembelian dan tidak diperpanjang otomatis.</li><li>Harga dapat berubah sewaktu-waktu, tetapi tidak memengaruhi paket yang sudah dibayar.</li></ul><h2>Konten</h2><p>Ringkasan di Readora ditulis untuk membantu memahami gagasan utama buku dan tidak menggantikan buku aslinya. Konten tidak boleh disalin, dijual kembali, atau disebarluaskan tanpa izin.</p><h2>Komunitas</h2><p>Komentar harus sopan dan tidak mengandung promosi, ujaran kebencian, atau bocoran isi tanpa peringatan. Kami dapat menyembunyikan komentar yang melanggar.</p><h2>Libbi</h2><p>Jawaban Libbi dibuat oleh AI dan dapat keliru. Gunakan dengan pertimbanganmu sendiri, terutama untuk keputusan keuangan atau kesehatan.</p><h2>Perubahan</h2><p>Kami dapat memperbarui syarat ini. Perubahan penting akan diberitahukan melalui aplikasi.</p>',
            ],
            'refund' => [
                'title' => 'Kebijakan Refund',
                'excerpt' => 'Kapan dan bagaimana kamu bisa meminta pengembalian dana.',
                'body' => '<p>Kami ingin kamu puas dengan Readora. Jika paket tidak sesuai harapan, kamu dapat mengajukan refund dengan ketentuan berikut.</p><h2>Syarat pengajuan</h2><ul><li>Diajukan paling lambat 7 hari setelah pembayaran berhasil.</li><li>Diajukan dari halaman pesanan di aplikasi, disertai alasan singkat.</li><li>Pembelian token Libbi yang sudah dipakai tidak dapat dikembalikan.</li></ul><h2>Proses</h2><p>Tim kami meninjau setiap pengajuan secara manual. Selama ditinjau, akses paket tetap aktif. Jika disetujui, dana dikembalikan ke metode pembayaran asal dan akses paket dihentikan.</p><h2>Pembayaran ganda</h2><p>Jika kamu tidak sengaja membayar dua kali, pembayaran kedua selalu kami kembalikan penuh.</p>',
            ],
        ];
    }

    /**
     * @param  array{monthly: MembershipPlan, yearly: MembershipPlan, family: MembershipPlan}  $plans
     */
    private function weightedPlan(array $plans): MembershipPlan
    {
        $roll = $this->random->getFloat(0, 1);

        return match (true) {
            $roll < 0.56 => $plans['monthly'],
            $roll < 0.9 => $plans['yearly'],
            default => $plans['family'],
        };
    }

    private function orderStatus(CarbonImmutable $orderedAt): OrderStatus
    {
        if ($orderedAt->gt($this->now->subDay()) && $this->chance(0.4)) {
            return OrderStatus::Pending;
        }

        $roll = $this->random->getFloat(0, 1);

        return match (true) {
            $roll < 0.8 => OrderStatus::Paid,
            $roll < 0.93 => OrderStatus::Expired,
            default => OrderStatus::Failed,
        };
    }

    /**
     * A coupon that was valid when the order was placed.
     *
     * @param  array<string, Coupon>  $coupons
     */
    private function couponFor(array $coupons, CarbonImmutable $orderedAt): ?Coupon
    {
        $valid = array_values(array_filter($coupons, fn (Coupon $coupon): bool => ($coupon->starts_at === null || $coupon->starts_at->lte($orderedAt))
            && ($coupon->expires_at === null || $coupon->expires_at->gte($orderedAt))));

        return $valid === [] ? null : $valid[$this->random->getInt(0, count($valid) - 1)];
    }

    /**
     * A moment in the last given days, skewed towards recent days by the power (below 1).
     */
    private function pastMoment(int $days, float $power): CarbonImmutable
    {
        $share = $this->random->getFloat(0, 1) ** $power;

        return $this->now->subSeconds((int) ((1 - $share) * $days * 86400));
    }

    private function between(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        return $to->lte($from) ? $to : $from->addSeconds($this->random->getInt(0, $to->getTimestamp() - $from->getTimestamp()));
    }

    /**
     * The same order on every run, unlike Collection::shuffle().
     *
     * @template T
     *
     * @param  Collection<int, T>  $items
     * @return Collection<int, T>
     */
    private function shuffled(Collection $items): Collection
    {
        return collect($this->random->shuffleArray($items->values()->all()));
    }

    private function chance(float $probability): bool
    {
        return $this->random->getFloat(0, 1) < $probability;
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return list<T>
     */
    private function pickMany(array $items, int $count): array
    {
        if ($count <= 0 || $items === []) {
            return [];
        }

        $keys = (array) $this->random->pickArrayKeys($items, min($count, count($items)));

        return array_map(fn (int|string $key) => $items[$key], $keys);
    }
}
