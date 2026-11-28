<?php

use App\Models\AdminActivity;
use App\Models\Faq;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('successful admin changes are logged without the submitted values', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.7'])
        ->withHeader('User-Agent', 'Uji Browser')
        ->post(route('admin.faqs.store'), ['category' => 'general', 'question' => ['id' => 'Rahasia?'], 'answer' => ['id' => 'Jawaban rahasia'], 'is_active' => '1'])
        ->assertRedirect();

    $faq = Faq::query()->sole();
    $this->actingAs($admin)->delete(route('admin.faqs.destroy', $faq))->assertRedirect();

    $activities = AdminActivity::query()->orderBy('id')->get();

    expect($activities)->toHaveCount(2)
        ->and($activities[0]->user_id)->toBe($admin->id)
        ->and($activities[0]->action)->toBe('admin.faqs.store')
        ->and($activities[0]->method)->toBe('POST')
        ->and($activities[0]->path)->toBe('/admin/faqs')
        ->and($activities[0]->ip_address)->toBe('10.0.0.7')
        ->and($activities[0]->user_agent)->toBe('Uji Browser')
        ->and($activities[1]->action)->toBe('admin.faqs.destroy')
        ->and($activities[1]->subject)->toBe(['faq' => $faq->id])
        ->and(json_encode($activities->toArray()))->not->toContain('Jawaban rahasia');
});

test('page views and failed submissions are not logged', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.faqs.index'))->assertOk();
    $this->actingAs($admin)->post(route('admin.faqs.store'), ['category' => 'general', 'question' => ['id' => ''], 'answer' => ['id' => '']])->assertSessionHasErrors();
    $this->actingAs($admin)->delete(route('admin.faqs.destroy', 999999))->assertNotFound();

    expect(AdminActivity::query()->count())->toBe(0);
});

test('the audit log lists activity with readable labels and filters', function () {
    $first = User::factory()->admin()->create(['name' => 'Admin Satu']);
    $second = User::factory()->admin()->create(['name' => 'Admin Dua']);
    AdminActivity::query()->create(['user_id' => $first->id, 'action' => 'admin.books.update', 'method' => 'PUT', 'path' => '/admin/books/5', 'subject' => ['book' => 5], 'created_at' => now()->subDays(3)]);
    AdminActivity::query()->create(['user_id' => $second->id, 'action' => 'admin.refunds.approve', 'method' => 'POST', 'path' => '/admin/refunds/9/approve', 'created_at' => now()]);

    $this->actingAs($first)
        ->get(route('admin.activity.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/activity/index')
            ->has('activities.data', 2)
            ->where('activities.data.0.label', 'Menyetujui refund')
            ->where('activities.data.0.admin.name', 'Admin Dua')
            ->where('activities.data.1.subject', ['book' => 5]));

    $this->get(route('admin.activity.index', ['admin' => $first->id]))->assertInertia(fn (Assert $page) => $page->has('activities.data', 1)->where('activities.data.0.action', 'admin.books.update'));
    $this->get(route('admin.activity.index', ['action' => 'admin.refunds.approve']))->assertInertia(fn (Assert $page) => $page->has('activities.data', 1));
    $this->get(route('admin.activity.index', ['from' => now()->subDay()->toDateString()]))->assertInertia(fn (Assert $page) => $page->has('activities.data', 1)->where('activities.data.0.action', 'admin.refunds.approve'));
    $this->get(route('admin.activity.index', ['search' => 'books/5']))->assertInertia(fn (Assert $page) => $page->has('activities.data', 1));
});
