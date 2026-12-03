<?php

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Models\Highlight;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\SummaryChapter;
use App\Models\User;
use App\Services\Ai\AiTokenWallet;

beforeEach(function () {
    $this->withHeader('Accept-Language', 'id');
    $this->freezeTime();
});

test('a free reader sees the cheapest price', function () {
    MembershipPlan::factory()->create(['price' => 399000, 'is_active' => true]);
    MembershipPlan::factory()->create(['price' => 49000, 'is_active' => true]);
    MembershipPlan::factory()->create(['price' => 1000, 'is_active' => false]);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertOk()
        ->assertJsonPath('data.price_from', 49000)
        ->assertJsonPath('data.membership', null)
        ->assertJsonPath('data.last_order', null)
        ->assertJsonPath('data.streak_days', 0);
});

test('a member sees the plan and how long a refund is possible', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['name' => 'Keluarga', 'seats' => 4, 'is_active' => true]);
    Membership::factory()->for($user)->create(['membership_plan_id' => $plan->id, 'ends_at' => null]);
    $order = Order::factory()->create(['user_id' => $user->id, 'membership_plan_id' => $plan->id, 'status' => OrderStatus::Paid, 'paid_at' => now()->subDay()]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertJsonPath('data.membership.plan', 'Keluarga')
        ->assertJsonPath('data.membership.seats', 4)
        ->assertJsonPath('data.membership.is_owner', true)
        ->assertJsonPath('data.price_from', null)
        ->assertJsonPath('data.last_order.refundable_until', $order->paid_at->addDays(RefundRequest::WINDOW_DAYS)->toIso8601String());

    RefundRequest::factory()->create(['order_id' => $order->id, 'user_id' => $user->id, 'status' => RefundStatus::Pending]);

    $this->getJson(route('api.v1.me.overview'))
        ->assertJsonPath('data.last_order.refund_status', 'pending')
        ->assertJsonPath('data.last_order.refundable_until', null);
});

test('someone who joined a plan sees whose it is', function () {
    $owner = User::factory()->create(['name' => 'Sinta']);
    $plan = MembershipPlan::factory()->create(['seats' => 4]);
    $owned = Membership::factory()->for($owner)->create(['membership_plan_id' => $plan->id]);
    $user = User::factory()->create();
    Membership::factory()->for($user)->create(['membership_plan_id' => $plan->id, 'parent_membership_id' => $owned->id]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertJsonPath('data.membership.is_owner', false)
        ->assertJsonPath('data.membership.shared_by', 'Sinta');
});

test('the refund window closes and guests see nothing', function () {
    $this->getJson(route('api.v1.me.overview'))->assertUnauthorized();

    $order = Order::factory()->create(['status' => OrderStatus::Paid, 'paid_at' => now()->subDays(RefundRequest::WINDOW_DAYS + 1)]);

    $this->actingAs(User::query()->findOrFail($order->user_id), 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertJsonPath('data.last_order.refundable_until', null);
});

test('readers see how many highlights they keep', function () {
    $reader = User::factory()->create();
    $chapter = SummaryChapter::factory()->create();

    foreach ([0, 10] as $start) {
        Highlight::query()->create(['user_id' => $reader->id, 'summary_chapter_id' => $chapter->id, 'start_offset' => $start, 'end_offset' => $start + 4, 'quote' => 'Kata']);
    }

    Highlight::query()->create(['user_id' => User::factory()->create()->id, 'summary_chapter_id' => $chapter->id, 'start_offset' => 0, 'end_offset' => 4, 'quote' => 'Kata']);

    $this->actingAs($reader, 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertOk()
        ->assertJsonPath('data.highlights_count', 2);
});

test('readers see their own libbi token balance', function () {
    $user = User::factory()->create();
    $wallet = app(AiTokenWallet::class);
    $wallet->creditPurchase(Order::factory()->paid()->topUp(25)->for($user)->create());
    $wallet->creditPurchase(Order::factory()->paid()->topUp(90)->for(User::factory()->create())->create());

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertOk()
        ->assertJsonPath('data.ai_token_balance', 25);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('api.v1.me.overview'))
        ->assertJsonPath('data.ai_token_balance', 0);
});
