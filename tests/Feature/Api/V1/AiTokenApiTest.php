<?php

use App\Enums\AiFeature;
use App\Enums\AiTokenTransactionType;
use App\Enums\BookStatus;
use App\Enums\DeepDiveStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SettingGroup;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiTokenTransaction;
use App\Models\AiTopUpPackage;
use App\Models\Book;
use App\Models\DeepDiveReport;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Ai\AiTokenCosts;
use App\Services\Ai\AiTokenWallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const TOP_UP_TEST_SECRET = 'rahasia-uji-top-up';

beforeEach(function () {
    $this->withHeader('Accept-Language', 'id');
    config([
        'services.openai.key' => 'sk-test-key-for-fake-http-only',
        'services.singapay' => [
            'base_url' => 'https://singapay.test',
            'partner_id' => 'partner-uji',
            'client_id' => 'client-uji',
            'client_secret' => TOP_UP_TEST_SECRET,
            'account_id' => 'ACCOUNT01',
        ],
    ]);
    Cache::forget('singapay:access-token');
    $this->member = tokenMember();
});

function tokenMember(): User
{
    $member = User::factory()->create();
    Membership::factory()->for($member)->create();

    return $member;
}

function setTokenRules(int $dailyLimit, int $messageCost = 2, int $deepDiveCost = 0): void
{
    app(SettingRepository::class)->save(SettingGroup::Ai, ['assistant_daily_limit' => $dailyLimit]);
    app(AiTokenCosts::class)->save([AiFeature::AssistantMessage->value => $messageCost, AiFeature::DeepDive->value => $deepDiveCost]);
}

function fakeTopUpServices(int $openAiStatus = 200): void
{
    Http::fake([
        'singapay.test/api/v1.1/access-token/b2b' => Http::response(['data' => ['access_token' => 'token-uji', 'expires_in' => '3600']]),
        'singapay.test/api/v2.0/payment-link/*' => Http::response(['data' => ['payment_url' => 'https://pay.singapay.test/link']]),
        'api.openai.com/*' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Jawaban']]]],
            'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
        ], $openAiStatus),
    ]);
}

/**
 * A paid top-up whose tokens are already on the member's balance.
 */
function paidTopUp(User $user, int $tokens = 10): Order
{
    $order = Order::factory()->paid()->topUp($tokens)->for($user)->create();
    app(AiTokenWallet::class)->creditPurchase($order);

    return $order;
}

function tokenBalance(User $user): int
{
    return app(AiTokenWallet::class)->balance($user->id);
}

function notifyTopUpPaid(Order $order, string $transaction = 'TRX0001', string $status = 'paid'): void
{
    $payload = ['data' => [
        'payment' => ['additional_info' => ['payment_link' => ['reff_no' => $order->order_number]]],
        'transaction' => ['amount' => ['currency' => 'IDR', 'value' => "{$order->total}.00"], 'reff_no' => $transaction, 'status' => $status, 'type' => 'pl'],
    ]];
    $timestamp = (string) now()->timestamp;
    $hash = hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    test()->withHeaders([
        'Authorization' => 'Bearer token-webhook',
        'X-Signature' => hash_hmac('sha512', "POST:/api/v1/webhooks/singapay:token-webhook:{$hash}:{$timestamp}", TOP_UP_TEST_SECRET),
        'X-Timestamp' => $timestamp,
    ])->postJson('/api/v1/webhooks/singapay', $payload)->assertOk();
}

function publishedDeepDive(): Book
{
    $book = Book::factory()->create(['status' => BookStatus::Published]);
    DeepDiveReport::query()->create(['book_id' => $book->id, 'locale' => 'id', 'status' => DeepDiveStatus::Published, 'content' => 'Isi rahasia']);

    return $book;
}

test('a member can start a top-up and reuses the open order', function () {
    fakeTopUpServices();
    $package = AiTopUpPackage::factory()->create(['name' => 'Hemat', 'tokens' => 500, 'price' => 45000]);
    $this->actingAs($this->member, 'sanctum');

    foreach ([1, 2] as $attempt) {
        $this->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])
            ->assertCreated()
            ->assertJsonPath('data.type', 'ai_top_up')
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.top_up', ['slug' => $package->slug, 'name' => 'Hemat', 'tokens' => 500])
            ->assertJsonPath('data.total', 45000)
            ->assertJsonPath('data.payment_url', 'https://pay.singapay.test/link');
    }

    expect(Order::query()->count())->toBe(1)->and(tokenBalance($this->member))->toBe(0);
});

test('a changed package price or token amount starts a new order', function (array $change) {
    fakeTopUpServices();
    $package = AiTopUpPackage::factory()->create(['tokens' => 500, 'price' => 45000]);
    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])->assertCreated();

    $package->update($change);

    $this->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])->assertCreated();
    expect(Order::query()->count())->toBe(2);
})->with(['price' => [['price' => 50000]], 'tokens' => [['tokens' => 600]]]);

test('a top-up needs a membership and an active package', function () {
    Http::fake();
    $package = AiTopUpPackage::factory()->create();
    $inactive = AiTopUpPackage::factory()->create(['is_active' => false]);

    $this->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])->assertJsonValidationErrors('package');
    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $inactive->slug])->assertJsonValidationErrors('package');

    expect(Order::query()->count())->toBe(0);
    Http::assertNothingSent();
});

test('a failed payment link does not expose details and fails the order', function () {
    Http::fake(['singapay.test/*' => Http::response(['error' => 'rahasia internal'], 500)]);
    $package = AiTopUpPackage::factory()->create();

    $this->actingAs($this->member, 'sanctum')
        ->postJson(route('api.v1.ai.top-ups.orders.store'), ['package' => $package->slug])
        ->assertServiceUnavailable()
        ->assertDontSee('rahasia internal');

    expect(Order::query()->firstOrFail()->status)->toBe(OrderStatus::Failed);
});

test('tokens arrive once, only after the paid webhook, with the amount that was ordered', function () {
    $order = Order::factory()->topUp(500)->for($this->member)->create();
    Payment::factory()->for($order)->create(['provider_reference' => $order->order_number]);
    $order->aiTopUpPackage->update(['tokens' => 9]);

    notifyTopUpPaid($order);
    notifyTopUpPaid($order);
    notifyTopUpPaid($order, 'TRX0002');

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and(tokenBalance($this->member))->toBe(500)
        ->and(AiTokenTransaction::query()->count())->toBe(1)
        ->and($this->member->memberships()->count())->toBe(1);
});

test('an expired payment gives no tokens', function () {
    $order = Order::factory()->topUp(500)->for($this->member)->create();
    Payment::factory()->for($order)->create(['provider_reference' => $order->order_number]);

    notifyTopUpPaid($order, status: 'expired');

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)->and(tokenBalance($this->member))->toBe(0);
});

test('a top-up paid after the account was deleted is kept without tokens', function () {
    $order = Order::factory()->topUp(500)->for($this->member)->create();
    Payment::factory()->for($order)->create(['provider_reference' => $order->order_number]);
    $this->member->delete();

    notifyTopUpPaid($order);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)->and(AiTokenTransaction::query()->count())->toBe(0);
});

test('libbi uses the daily quota first, then tokens, then stops', function () {
    setTokenRules(dailyLimit: 1, messageCost: 2);
    fakeTopUpServices();
    paidTopUp($this->member, 3);
    $this->actingAs($this->member, 'sanctum');
    $send = fn () => $this->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Halo']);

    $send()->assertCreated()->assertJsonPath('data.usage', ['remaining_today' => 0, 'token_balance' => 3, 'token_cost' => 2]);
    $send()->assertCreated()->assertJsonPath('data.usage', ['remaining_today' => 0, 'token_balance' => 1, 'token_cost' => 2]);
    $send()->assertTooManyRequests()->assertJson(['code' => 'ai_quota_exceeded', 'remaining_today' => 0, 'token_balance' => 1, 'token_cost' => 2]);

    $usage = AiTokenTransaction::query()->where('type', AiTokenTransactionType::Usage)->sole();

    expect($usage)->feature->toBe(AiFeature::AssistantMessage)->amount->toBe(-2)->balance_after->toBe(1);
    $this->getJson(route('api.v1.assistant.status'))->assertJsonPath('data.token_balance', 1)->assertJsonPath('data.token_cost', 2);
});

test('a message cost of zero keeps libbi within the daily quota', function () {
    setTokenRules(dailyLimit: 1, messageCost: 0);
    fakeTopUpServices();
    paidTopUp($this->member);
    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Satu'])->assertCreated();

    $this->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Dua'])->assertTooManyRequests();

    expect(tokenBalance($this->member))->toBe(10);
});

test('tokens do not replace a membership', function () {
    setTokenRules(dailyLimit: 1);
    Http::fake();
    $user = User::factory()->create();
    paidTopUp($user);

    $this->actingAs($user, 'sanctum')->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Halo'])->assertForbidden();

    expect(tokenBalance($user))->toBe(10);
    Http::assertNothingSent();
});

test('a failed ai call gives the tokens back', function () {
    setTokenRules(dailyLimit: 0);
    fakeTopUpServices(openAiStatus: 500);
    paidTopUp($this->member);

    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Halo'])->assertServiceUnavailable();

    expect(tokenBalance($this->member))->toBe(10)
        ->and(AiTokenTransaction::query()->latest('id')->first()->type)->toBe(AiTokenTransactionType::UsageReturn);
});

test('an answer that cannot be stored gives the tokens back', function () {
    setTokenRules(dailyLimit: 0);
    fakeTopUpServices();
    paidTopUp($this->member);
    AiMessage::creating(fn () => throw new RuntimeException('Database mati.'));

    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Halo'])->assertServerError();

    expect(tokenBalance($this->member))->toBe(10)->and(AiConversation::query()->count())->toBe(0);
});

test('reading a locked deep dive never takes tokens', function () {
    setTokenRules(dailyLimit: 20, deepDiveCost: 4);
    paidTopUp($this->member);

    $this->actingAs($this->member, 'sanctum')
        ->getJson(route('api.v1.books.deep-dive', publishedDeepDive()))
        ->assertPaymentRequired()
        ->assertJson(['code' => 'deep_dive_locked', 'token_cost' => 4, 'token_balance' => 10])
        ->assertDontSee('Isi rahasia');

    expect(tokenBalance($this->member))->toBe(10);
});

test('unlocking a deep dive takes tokens once and only for that member', function () {
    setTokenRules(dailyLimit: 20, deepDiveCost: 4);
    paidTopUp($this->member);
    $book = publishedDeepDive();
    $this->actingAs($this->member, 'sanctum');

    $this->postJson(route('api.v1.books.deep-dive.unlock', $book))->assertOk()->assertJsonPath('data.content', 'Isi rahasia');
    $this->postJson(route('api.v1.books.deep-dive.unlock', $book))->assertOk();
    $this->getJson(route('api.v1.books.deep-dive', $book))->assertOk()->assertJsonPath('data.content', 'Isi rahasia');

    expect(tokenBalance($this->member))->toBe(6);
    $this->actingAs(tokenMember(), 'sanctum')->getJson(route('api.v1.books.deep-dive', $book))->assertPaymentRequired();
});

test('a deep dive stays locked without enough tokens', function () {
    setTokenRules(dailyLimit: 20, deepDiveCost: 11);
    paidTopUp($this->member);
    $book = publishedDeepDive();

    $this->actingAs($this->member, 'sanctum')
        ->postJson(route('api.v1.books.deep-dive.unlock', $book))
        ->assertPaymentRequired()
        ->assertJson(['code' => 'insufficient_tokens', 'token_cost' => 11, 'token_balance' => 10]);

    $this->getJson(route('api.v1.books.deep-dive', $book))->assertPaymentRequired();
    expect(tokenBalance($this->member))->toBe(10);
});

test('non members cannot unlock a deep dive', function () {
    setTokenRules(dailyLimit: 20, deepDiveCost: 4);
    $user = User::factory()->create();
    paidTopUp($user);

    $this->actingAs($user, 'sanctum')->postJson(route('api.v1.books.deep-dive.unlock', publishedDeepDive()))->assertForbidden();

    expect(tokenBalance($user))->toBe(10);
});

test('requesting a top-up refund sets its tokens aside so they cannot be spent', function () {
    $order = paidTopUp($this->member);
    $refund = fn () => $this->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Saya salah memilih paket']);
    $this->actingAs($this->member, 'sanctum');

    $refund()->assertCreated();
    expect(tokenBalance($this->member))->toBe(0);

    $refund()->assertUnprocessable();
    expect(AiTokenTransaction::query()->where('type', AiTokenTransactionType::RefundHold)->count())->toBe(1);
});

test('a top-up whose tokens were used cannot be refunded', function () {
    $order = paidTopUp($this->member);
    app(AiTokenWallet::class)->spend($this->member, AiFeature::AssistantMessage, 1);

    $this->actingAs($this->member, 'sanctum')
        ->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Saya salah memilih paket'])
        ->assertJsonValidationErrors(['order' => 'Token dari order ini sudah terpakai.']);

    expect(tokenBalance($this->member))->toBe(9)->and(RefundRequest::query()->count())->toBe(0);
});

test('deciding a top-up refund keeps or returns the tokens', function (string $decision, int $balance, OrderStatus $status) {
    $order = paidTopUp($this->member);
    $this->actingAs($this->member, 'sanctum')->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Saya salah memilih paket'])->assertCreated();
    $refund = RefundRequest::query()->sole();

    $this->actingAs(User::factory()->admin()->create(), 'web')
        ->post(route("admin.refunds.{$decision}", $refund), ['admin_note' => 'Sudah dicek'])
        ->assertSessionHasNoErrors();

    expect(tokenBalance($this->member))->toBe($balance)
        ->and($order->refresh()->status)->toBe($status)
        ->and($refund->refresh()->status)->not->toBe(RefundStatus::Pending);
})->with([
    'approved' => ['approve', 0, OrderStatus::Refunded],
    'rejected' => ['reject', 10, OrderStatus::Paid],
]);

test('members only see their own balance and history', function () {
    paidTopUp(tokenMember(), 99);
    $order = paidTopUp($this->member, 10);

    $this->getJson(route('api.v1.me.ai-tokens'))->assertUnauthorized();
    $this->actingAs($this->member, 'sanctum')
        ->getJson(route('api.v1.me.ai-tokens'))
        ->assertOk()
        ->assertJsonPath('data.balance', 10)
        ->assertJsonCount(1, 'data.transactions')
        ->assertJsonPath('data.transactions.0.type', 'purchase')
        ->assertJsonPath('data.transactions.0.amount', 10)
        ->assertJsonPath('data.transactions.0.order_id', $order->id)
        ->assertJsonPath('meta.total', 1);
});

test('the order list mixes memberships and top-ups', function () {
    Order::factory()->paid()->for($this->member)->create(['created_at' => now()->subDay()]);
    paidTopUp($this->member);

    $this->actingAs($this->member, 'sanctum')
        ->getJson(route('api.v1.orders.index'))
        ->assertOk()
        ->assertJsonPath('data.*.type', ['ai_top_up', 'membership'])
        ->assertJsonPath('data.1.top_up', null);
});

test('the balance shows how many free messages are left today', function () {
    setTokenRules(dailyLimit: 3, messageCost: 1);
    fakeTopUpServices();
    $this->actingAs($this->member, 'sanctum');

    $this->postJson(route('api.v1.assistant.messages.store'), ['message' => 'Halo'])->assertCreated();

    $this->getJson(route('api.v1.me.ai-tokens'))
        ->assertOk()
        ->assertJsonPath('data.daily_limit', 3)
        ->assertJsonPath('data.remaining_today', 2)
        ->assertJsonPath('data.token_costs.assistant_message', 1);
});
